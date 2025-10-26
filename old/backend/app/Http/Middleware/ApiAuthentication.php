<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ApiAuthentication
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Define public routes that don't require authentication
        $publicRoutes = [
            'api/auth/register',
            'api/auth/login',
            'api/test',
            'api/debug-user',
            'api/stores',
            'api/products',
            'api/categories',
            'api/payment-methods',
            'api/shipping/methods',
            'api/shipping/zones',
            'api/search',
        ];

        // Check if the current route is public
        $currentRoute = $request->path();
        if (in_array($currentRoute, $publicRoutes)) {
            return $next($request);
        }

        // Check if the request has a valid token
        if (!$request->bearerToken()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. No token provided.',
            ], 401);
        }

        // Rate limiting
        $key = 'api:' . $request->ip();
        $maxAttempts = 60; // 60 requests per minute
        $decayMinutes = 1;

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json([
                'success' => false,
                'message' => 'Too many attempts. Please try again in ' . $seconds . ' seconds.',
            ], 429);
        }

        RateLimiter::hit($key, $decayMinutes * 60);

        return $next($request);
    }
} 