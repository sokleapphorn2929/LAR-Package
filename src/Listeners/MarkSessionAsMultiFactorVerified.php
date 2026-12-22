<?php

namespace LarPackage\AuthKit\Listeners;

use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Passkeys\Events\PasskeyRegistered;
use Laravel\Passkeys\Events\PasskeyVerified;

class MarkSessionAsMultiFactorVerified
{
    /**
     * Mark the current session as having verified a passkey or TOTP code.
     *
     * These events only fire after a successful second-factor ceremony, so
     * the "auth-kit.mfa" middleware can trust this timestamp instead of
     * merely checking whether the account has a second factor configured.
     */
    public function handle(object $event): void
    {
        if (! in_array($event::class, [
            ValidTwoFactorAuthenticationCodeProvided::class,
            TwoFactorAuthenticationConfirmed::class,
            PasskeyVerified::class,
            PasskeyRegistered::class,
        ], true)) {
            return;
        }

        $request = app('request');

        if ($request->hasSession()) {
            $request->session()->put('auth_kit.mfa_verified_at', time());
        }
    }
}
