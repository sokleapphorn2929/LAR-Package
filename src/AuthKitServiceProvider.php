<?php

namespace LarPackage\AuthKit;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Laravel\Fortify\Events\PasswordUpdatedViaController;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;
use Laravel\Passkeys\Events\PasskeyVerified;
use LarPackage\AuthKit\Actions\CreateNewUser;
use LarPackage\AuthKit\Actions\EmailOtpChallenge;
use LarPackage\AuthKit\Actions\ResetUserPassword;
use LarPackage\AuthKit\Console\InstallCommand;
use LarPackage\AuthKit\Http\Middleware\RateLimitAuthEndpoints;
use LarPackage\AuthKit\Http\Middleware\RequireMultiFactorAuthentication;
use LarPackage\AuthKit\Listeners\MarkSessionAsMultiFactorVerified;
use LarPackage\AuthKit\Listeners\NotifyUserOfSecurityChange;

class AuthKitServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/auth-kit.php', 'auth-kit');

        /*
         * Secure defaults for the actions Fortify uses when no application
         * specific implementation has been bound. Applications may still
         * override these in their own FortifyServiceProvider.
         */
        if (! $this->app->bound(CreatesNewUsers::class)) {
            $this->app->singleton(CreatesNewUsers::class, CreateNewUser::class);
        }

        if (! $this->app->bound(ResetsUserPasswords::class)) {
            $this->app->singleton(ResetsUserPasswords::class, ResetUserPassword::class);
        }

        /*
         * Require confirmation when enabling 2FA and require a recent
         * password confirmation before changing 2FA or passkey settings.
         * Values already provided by the application are respected.
         */
        if (config('fortify-options.two-factor-authentication') === null) {
            config(['fortify-options.two-factor-authentication' => [
                'confirm' => true,
                'confirmPassword' => true,
            ]]);
        }

        if (config('fortify-options.passkeys') === null) {
            config(['fortify-options.passkeys' => ['confirmPassword' => true]]);
        }

        /*
         * Give Fortify's auth endpoints named rate limiters unless the
         * application configured its own.
         */
        foreach ([
            'login' => 'auth-kit-login',
            'two-factor' => 'auth-kit-two-factor',
            'passkeys' => 'auth-kit-passkeys',
            'confirm-password' => 'auth-kit-confirm-password',
        ] as $option => $limiter) {
            if (! config("fortify.limiters.{$option}")) {
                config(["fortify.limiters.{$option}" => $limiter]);
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'auth-kit');

        $this->registerPublishing();
        $this->registerRoutes();
        $this->registerFortifyViews();
        $this->registerRateLimiters();
        $this->registerEventListeners();
        $this->registerMiddleware();
        $this->registerAdditionalWebMiddleware();
        $this->configureLoginPipeline();

        View::composer('auth-kit::*', function ($view) {
            $view->with('authKitLayout', config('auth-kit.layout', 'auth-kit::layout'));
        });
    }

    /**
     * Configure the publishable package resources.
     */
    protected function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/auth-kit.php' => config_path('auth-kit.php'),
        ], 'auth-kit-config');

        $this->publishes([
            __DIR__.'/../stubs/fortify.php' => config_path('fortify.php'),
        ], 'auth-kit-fortify-config');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/auth-kit'),
        ], 'auth-kit-views');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'auth-kit-migrations');

        $this->commands([InstallCommand::class]);
    }

    /**
     * Register the package's own routes (account security + bundled assets).
     */
    protected function registerRoutes(): void
    {
        Route::middleware(config('fortify.middleware', ['web']))
            ->prefix(trim((string) config('auth-kit.route_prefix', 'auth-kit'), '/'))
            ->name('auth-kit.')
            ->group(__DIR__.'/../routes/web.php');
    }

    /**
     * Tell Fortify to render the package's Blade views.
     */
    protected function registerFortifyViews(): void
    {
        if (! config('auth-kit.register_fortify_views', true)) {
            return;
        }

        Fortify::loginView('auth-kit::auth.login');
        Fortify::registerView('auth-kit::auth.register');
        Fortify::twoFactorChallengeView('auth-kit::auth.two-factor-challenge');
        Fortify::confirmPasswordView('auth-kit::auth.confirm-password');
        Fortify::requestPasswordResetLinkView('auth-kit::auth.forgot-password');
        Fortify::resetPasswordView(fn (Request $request) => view('auth-kit::auth.reset-password', [
            'request' => $request,
        ]));
        Fortify::verifyEmailView('auth-kit::auth.verify-email');
    }

    /**
     * Register the named rate limiters used by Fortify's routes.
     */
    protected function registerRateLimiters(): void
    {
        RateLimiter::for('auth-kit-login', function (Request $request) {
            $username = Str::lower(trim((string) $request->input(Fortify::username(), '')));

            return Limit::perMinute($this->limit('login'))
                ->by($username.'|'.$request->ip());
        });

        RateLimiter::for('auth-kit-two-factor', function (Request $request) {
            return Limit::perMinute($this->limit('two_factor'))
                ->by((string) ($request->session()->get('login.id') ?: $request->ip()));
        });

        RateLimiter::for('auth-kit-passkeys', function (Request $request) {
            // Never key by the credential id from the request: it is
            // attacker-controlled and could be varied to bypass the limit.
            // Guests are limited by IP because a session id can be reset.
            $identity = $request->user()?->getAuthIdentifier() ?? 'guest';

            return Limit::perMinute($this->limit('passkeys'))
                ->by($identity.'|'.$request->ip());
        });

        RateLimiter::for('auth-kit-confirm-password', function (Request $request) {
            return Limit::perMinute($this->limit('confirm_password'))
                ->by($request->user()?->getAuthIdentifier().'|'.$request->ip());
        });

        RateLimiter::for('auth-kit-email-otp', function (Request $request) {
            $challenge = $request->session()->get('auth_kit.email_otp');

            $identity = is_array($challenge) && isset($challenge['user_id'])
                ? $challenge['user_id']
                : $request->ip();

            return Limit::perMinute($this->limit('email_otp'))
                ->by($identity.'|'.$request->ip());
        });
    }

    /**
     * Insert the email-code challenge into Fortify's login pipeline.
     *
     * Custom pipelines (config/fortify.php "pipelines.login", or
     * Fortify::authenticateThrough) are left untouched.
     */
    protected function configureLoginPipeline(): void
    {
        if (! config('auth-kit.email_otp.enabled', true)) {
            return;
        }

        if (config('fortify.pipelines.login') !== null) {
            return;
        }

        config(['fortify.pipelines.login' => array_values(array_filter([
            config('fortify.limiters.login') ? null : EnsureLoginIsNotThrottled::class,
            config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
            Features::enabled(Features::twoFactorAuthentication())
                ? RedirectsIfTwoFactorAuthenticatable::class
                : null,
            EmailOtpChallenge::class,
            AttemptToAuthenticate::class,
            PrepareAuthenticatedSession::class,
        ]))]);
    }

    /**
     * Notify users when a security setting changes.
     */
    protected function registerEventListeners(): void
    {
        Event::listen([
            TwoFactorAuthenticationEnabled::class,
            TwoFactorAuthenticationDisabled::class,
            PasswordUpdatedViaController::class,
            PasskeyRegistered::class,
            PasskeyDeleted::class,
        ], NotifyUserOfSecurityChange::class);

        Event::listen([
            ValidTwoFactorAuthenticationCodeProvided::class,
            TwoFactorAuthenticationConfirmed::class,
            PasskeyVerified::class,
            PasskeyRegistered::class,
        ], MarkSessionAsMultiFactorVerified::class);
    }

    /**
     * Register middleware aliases provided by the package.
     */
    protected function registerMiddleware(): void
    {
        $this->app['router']->aliasMiddleware('auth-kit.mfa', RequireMultiFactorAuthentication::class);
    }

    /**
     * Rate limit Fortify's registration and password-reset-link routes.
     */
    protected function registerAdditionalWebMiddleware(): void
    {
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);

        if (method_exists($kernel, 'appendMiddlewareToGroup')
            && isset($kernel->getMiddlewareGroups()['web'])) {
            $kernel->appendMiddlewareToGroup('web', RateLimitAuthEndpoints::class);

            return;
        }

        $this->app['router']->pushMiddlewareToGroup('web', RateLimitAuthEndpoints::class);
    }

    /**
     * Read a rate limit from config.
     */
    protected function limit(string $key): int
    {
        return max(1, (int) config("auth-kit.rate_limits.{$key}", 5));
    }
}
