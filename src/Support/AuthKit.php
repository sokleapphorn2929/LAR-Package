<?php

namespace LarPackage\AuthKit\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

class AuthKit
{
    /**
     * The configured user model class.
     */
    public static function userModel(): string
    {
        return config('auth-kit.user_model')
            ?: config('auth.providers.'.config('auth.defaults.provider', 'users').'.model')
            ?: \App\Models\User::class;
    }

    /**
     * The database table for the configured user model.
     */
    public static function userTable(): string
    {
        $model = static::userModel();

        return (new $model)->getTable();
    }

    /**
     * Is the given Fortify feature enabled?
     */
    public static function feature(string $feature): bool
    {
        return Features::enabled($feature);
    }

    public static function registrationEnabled(): bool
    {
        return Features::enabled(Features::registration());
    }

    public static function passwordResetEnabled(): bool
    {
        return Features::enabled(Features::resetPasswords());
    }

    public static function emailVerificationEnabled(): bool
    {
        return Features::enabled(Features::emailVerification());
    }

    public static function emailOtpEnabled(): bool
    {
        return (bool) config('auth-kit.email_otp.enabled', true);
    }

    public static function emailQueueEnabled(): bool
    {
        return (bool) config('auth-kit.email.queue.enabled', false);
    }

    public static function twoFactorEnabled(): bool
    {
        return Features::enabled(Features::twoFactorAuthentication());
    }

    public static function passkeysEnabled(): bool
    {
        return Features::enabled(Features::passkeys());
    }

    /**
     * Does Fortify's two-factor feature require password confirmation to manage?
     */
    public static function twoFactorRequiresPasswordConfirmation(): bool
    {
        return Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword');
    }

    /**
     * Does Fortify's passkeys feature require password confirmation to manage?
     */
    public static function passkeysRequirePasswordConfirmation(): bool
    {
        return Features::optionEnabled(Features::passkeys(), 'confirmPassword');
    }

    /**
     * Generate a URL for a named route when it exists.
     */
    public static function route(string $name, mixed $parameters = [], bool $absolute = true): ?string
    {
        return Route::has($name) ? route($name, $parameters, $absolute) : null;
    }

    /**
     * Generate the URL of a bundled asset.
     */
    public static function asset(string $path): string
    {
        return route('auth-kit.asset', ['path' => ltrim($path, '/')]);
    }

    /**
     * Has the current session confirmed its password within the timeout?
     */
    public static function passwordConfirmed(?Request $request = null): bool
    {
        $request ??= request();

        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);
        $timeout = (int) config('auth.password_timeout', 10800);

        return $confirmedAt > 0 && (time() - $confirmedAt) <= $timeout;
    }

    /**
     * Does the user have two-factor authentication confirmed?
     */
    public static function hasTwoFactor(?Authenticatable $user): bool
    {
        return $user !== null
            && method_exists($user, 'hasEnabledTwoFactorAuthentication')
            && $user->hasEnabledTwoFactorAuthentication();
    }

    /**
     * Does the user have at least one passkey?
     */
    public static function hasPasskeys(?Authenticatable $user): bool
    {
        return $user !== null
            && method_exists($user, 'hasPasskeysEnabled')
            && $user->hasPasskeysEnabled();
    }

    /**
     * Password policy hint shown on the registration screen.
     */
    public static function passwordHint(): string
    {
        $config = config('auth-kit.password', []);
        $parts = [];

        $parts[] = 'at least '.(int) ($config['min'] ?? 12).' characters';

        if (! empty($config['mixed_case'])) {
            $parts[] = 'upper and lower case letters';
        }

        if (! empty($config['numbers'])) {
            $parts[] = 'a number';
        }

        if (! empty($config['symbols'])) {
            $parts[] = 'a symbol';
        }

        return 'Use '.implode(', ', $parts).'.';
    }
}
