<?php

namespace LarPackage\AuthKit\Actions;

use Illuminate\Auth\Events\Failed;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;
use LarPackage\AuthKit\Support\EmailOtpService;

class EmailOtpChallenge
{
    public function __construct(
        protected StatefulGuard $guard,
        protected LoginRateLimiter $limiter,
        protected EmailOtpService $otp,
    ) {
    }

    /**
     * Require an emailed 6-digit code after a valid password check.
     *
     * Runs after Fortify's TOTP redirect and before AttemptToAuthenticate. It
     * short-circuits with a redirect to the email-code challenge; otherwise
     * it passes the request to Fortify's normal authentication pipeline.
     */
    public function handle($request, $next)
    {
        if (! $this->otp->enabled()) {
            return $next($request);
        }

        /*
         * A custom Fortify::authenticateUsing() callback owns credential
         * validation and the resulting user lookup; do not interfere with it.
         */
        if (Fortify::$authenticateUsingCallback) {
            return $next($request);
        }

        $provider = $this->guard->getProvider();

        $user = $provider->retrieveByCredentials(
            $request->only(Fortify::username(), 'password')
        );

        if (! $user || ! $this->otp->requiresChallenge($user)) {
            return $next($request);
        }

        (new Timebox)->call(function (Timebox $timebox) use ($provider, $user, $request) {
            if (! $provider->validateCredentials($user, ['password' => $request->password])) {
                $this->throwFailedAuthenticationException($request, $user);
            }

            if (config('hashing.rehash_on_login', true)) {
                $provider->rehashPasswordIfRequired($user, ['password' => $request->password]);
            }

            $timebox->returnEarly();
        }, config('auth.timebox_duration', 200000));

        $request->session()->put('auth_kit.email_otp', [
            'user_id' => $user->getAuthIdentifier(),
            'remember' => $request->boolean('remember'),
        ]);

        $result = $this->otp->send($user);

        if (! $result['sent'] && in_array($result['reason'], ['failed', 'missing_email'], true)) {
            $request->session()->forget('auth_kit.email_otp');

            throw ValidationException::withMessages([
                Fortify::username() => ['We could not send your sign-in code. Please try again later.'],
            ]);
        }

        return $request->wantsJson()
            ? response()->json(['email_otp' => true])
            : redirect()->route('auth-kit.email-code.challenge');
    }

    /**
     * Throw a failed authentication validation exception.
     */
    protected function throwFailedAuthenticationException($request, $user = null): never
    {
        $this->limiter->increment($request);

        event(new Failed($this->guard?->name ?? config('fortify.guard'), $user, [
            Fortify::username() => $request->{Fortify::username()},
            'password' => $request->password,
        ]));

        throw ValidationException::withMessages([
            Fortify::username() => [trans('auth.failed')],
        ]);
    }
}
