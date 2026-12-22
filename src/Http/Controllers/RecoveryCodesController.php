<?php

namespace LarPackage\AuthKit\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use LarPackage\AuthKit\Support\AuthKit;

class RecoveryCodesController extends Controller
{
    /**
     * Show the user's two-factor recovery codes.
     */
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if (! AuthKit::twoFactorEnabled()
            || ! method_exists($user, 'recoveryCodes')
            || ! method_exists($user, 'hasEnabledTwoFactorAuthentication')
            || ! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('auth-kit.account')
                ->with('error', 'Two-factor authentication is not enabled on this account.');
        }

        return view('auth-kit::account.recovery-codes', [
            'user' => $user,
            'recoveryCodes' => (array) $user->recoveryCodes(),
        ]);
    }
}
