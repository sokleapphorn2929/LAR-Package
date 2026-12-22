<?php

namespace LarPackage\AuthKit\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\Fortify;
use LarPackage\AuthKit\Support\AuthKit;

class AccountController extends Controller
{
    /**
     * Show the account security overview.
     */
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $twoFactorAvailable = AuthKit::twoFactorEnabled()
            && method_exists($user, 'hasEnabledTwoFactorAuthentication');

        $twoFactorEnabled = $twoFactorAvailable && $user->hasEnabledTwoFactorAuthentication();

        $twoFactorPending = $twoFactorAvailable
            && Fortify::confirmsTwoFactorAuthentication()
            && ! is_null($user->two_factor_secret)
            && is_null($user->two_factor_confirmed_at);

        $passkeyAvailable = AuthKit::passkeysEnabled()
            && $user instanceof PasskeyUser
            && method_exists($user, 'passkeys');

        $passkeys = $passkeyAvailable
            ? $user->passkeys()->orderByDesc('id')->get()
            : collect();

        $confirmRequired = (AuthKit::twoFactorEnabled() && AuthKit::twoFactorRequiresPasswordConfirmation())
            || (AuthKit::passkeysEnabled() && AuthKit::passkeysRequirePasswordConfirmation());

        $passwordConfirmed = ! $confirmRequired || AuthKit::passwordConfirmed($request);

        $qrSvg = null;
        $secretKey = null;

        if ($twoFactorPending) {
            $qrSvg = $user->twoFactorQrCodeSvg();
            $secretKey = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
        }

        $recoveryCodes = [];

        if ($twoFactorEnabled && session('status') === 'two-factor-authentication-confirmed') {
            $recoveryCodes = (array) $user->recoveryCodes();
        }

        return view('auth-kit::account.show', [
            'user' => $user,
            'twoFactorAvailable' => $twoFactorAvailable,
            'twoFactorEnabled' => $twoFactorEnabled,
            'twoFactorPending' => $twoFactorPending,
            'passkeyAvailable' => $passkeyAvailable,
            'passkeys' => $passkeys,
            'confirmRequired' => $confirmRequired,
            'passwordConfirmed' => $passwordConfirmed,
            'qrSvg' => $qrSvg,
            'secretKey' => $secretKey,
            'recoveryCodes' => $recoveryCodes,
        ]);
    }
}
