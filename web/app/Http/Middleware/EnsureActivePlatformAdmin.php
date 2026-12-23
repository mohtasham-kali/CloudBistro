<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\AuthenticationException;

class EnsureActivePlatformAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $guard = Auth::guard('platform_admin');
        $admin = $guard->user();

        if ($admin === null || !$admin->is_active || $admin->role !== 'super_admin') {
            $guard->logout();

            if (!$request->expectsJson()) {
                return redirect()->guest(route('platform.login'));
            }
            throw new AuthenticationException('Unauthenticated.', ['platform_admin']);
        }

        Auth::shouldUse('platform_admin');

        return $next($request);
    }
}
