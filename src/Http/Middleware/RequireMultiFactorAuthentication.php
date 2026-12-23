<?php

namespace LarPackage\AuthKit\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use LarPackage\AuthKit\Support\AuthKit;

class RequireMultiFactorAuthentication
{
    /**
     * Require that the signed-in user has enabled 2FA or registered a passkey.
     *
     * Register this middleware under the "auth-kit.mfa" alias and attach it to
     * the routes that should be protected.
     */
    public function handle(Request $request, Closure $next, ?string $redirectRoute = null)
    {
        $user = $request->user();

        if ($user === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect()->guest(AuthKit::route('login') ?? '/login');
        }

        $verifiedAt = $request->hasSession()
            ? (int) $request->session()->get('auth_kit.mfa_verified_at', 0)
            : 0;
        $ttl = max(1, (int) config('auth-kit.mfa.session_ttl', 43200));

        if ($verifiedAt > 0 && (time() - $verifiedAt) <= $ttl) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Multi-factor authentication is required for this action.',
            ], 403);
        }

        $message = AuthKit::hasTwoFactor($user) || AuthKit::hasPasskeys($user) || AuthKit::emailOtpEnabled()
            ? 'Verify this sign-in with your passkey, authenticator app, or email sign-in code (sign out and sign in again if needed) before continuing.'
            : 'Add an authenticator app or a passkey to your account before continuing.';

        return redirect()
            ->route($redirectRoute ?: 'auth-kit.account')
            ->with('error', $message);

    }
}
