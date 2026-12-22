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

        if ($user !== null && ! AuthKit::hasTwoFactor($user) && ! AuthKit::hasPasskeys($user)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Multi-factor authentication is required for this action.',
                ], 403);
            }

            return redirect()
                ->route($redirectRoute ?: 'auth-kit.account')
                ->with('error', 'Add an authenticator app or a passkey to your account before continuing.');
        }

        return $next($request);
    }
}
