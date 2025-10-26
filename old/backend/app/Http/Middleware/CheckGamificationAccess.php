<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckGamificationAccess
{
    public function handle(Request $request, Closure $next)
    {
        // Check if user is authenticated
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // Check if user has access to gamification features
        if (!auth()->user()->can('access_gamification')) {
            abort(403, 'You do not have permission to access gamification features.');
        }

        return $next($request);
    }
} 