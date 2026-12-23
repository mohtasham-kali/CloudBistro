<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlatformAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('platform_admin')->check()) {
            return redirect()->route('platform.overview');
        }

        return response()->view('platform.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string'],
        ]);

        $key = 'platform-login:'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (!Auth::guard('platform_admin')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'The supplied platform credentials are invalid.']);
        }

        $admin = Auth::guard('platform_admin')->user();
        if (!$admin->is_active || $admin->role !== 'super_admin') {
            Auth::guard('platform_admin')->logout();
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'This platform account is not permitted to sign in.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $admin->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('platform.overview'));
    }

    public function logout(Request $request)
    {
        Auth::guard('platform_admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform.login.admin');
    }
}
