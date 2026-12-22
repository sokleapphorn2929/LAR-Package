<?php

namespace LarPackage\AuthKit\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class RateLimitAuthEndpoints
{
    /**
     * Rate limit Fortify endpoints that do not ship a limiter of their own.
     *
     * Fortify's registration and password-reset-link routes have no throttle
     * middleware by default. This middleware is appended to the "web" group
     * and only acts on those two route names.
     */
    public function handle(Request $request, Closure $next)
    {
        $buckets = [
            'register.store' => 'registration',
            'password.email' => 'password_reset',
        ];

        $routeName = $request->route()?->getName();
        $bucket = $routeName !== null ? ($buckets[$routeName] ?? null) : null;

        if ($bucket === null) {
            return $next($request);
        }

        $key = 'auth-kit:'.$bucket.':'.$request->ip();
        $maxAttempts = max(1, (int) config("auth-kit.rate_limits.{$bucket}", 5));

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);

            if ($request->expectsJson()) {
                return response()->json(
                    ['message' => 'Too many attempts. Please try again later.'],
                    429,
                    ['Retry-After' => $seconds],
                );
            }

            abort(429, 'Too many attempts. Please try again later.');
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
