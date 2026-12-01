<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $ipThrottleKey = 'login-ip|' . $request->ip();
        if (RateLimiter::tooManyAttempts($ipThrottleKey, 15)) {
            $seconds = RateLimiter::availableIn($ipThrottleKey);
            return back()->withErrors([
                'username' => 'Terlalu banyak percobaan masuk dari perangkat ini. Silakan coba kembali dalam ' . $seconds . ' detik demi keamanan toko.',
            ])->withInput($request->only('username'));
        }

        $throttleKey = Str::transliterate(Str::lower($request->input('username')) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'username' => 'Terlalu banyak percobaan masuk yang salah. Silakan coba kembali dalam ' . $seconds . ' detik demi keamanan toko.',
            ])->withInput($request->only('username'));
        }

        $credentials = $request->only('password');
        $loginInput = $request->input('username');

        // Check if input is email or username
        $fieldType = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $credentials[$fieldType] = $loginInput;
        $remember = false;

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            RateLimiter::clear($ipThrottleKey);
            $request->session()->regenerate();
            $user = Auth::user();

            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['username' => 'Akun Anda dinonaktifkan oleh pemilik toko.']);
            }

            return redirect()->intended(route('admin.dashboard'))
                ->with('success', 'Selamat datang kembali, ' . $user->name . ' (' . ucfirst($user->role) . ')');
        }

        RateLimiter::hit($throttleKey, 60);
        RateLimiter::hit($ipThrottleKey, 60);

        return back()->withErrors([
            'username' => 'Username atau kata sandi tidak cocok dengan data pengelola.',
        ])->withInput($request->only('username'));
    }

    public function logout(Request $request)
    {
        $isIdle = $request->query('reason') === 'idle' || $request->has('timeout');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($isIdle) {
            return redirect()->route('login')->with('info', 'Sesi Anda telah berakhir secara otomatis demi keamanan karena tidak ada aktivitas.');
        }

        return redirect()->route('login')->with('info', 'Anda telah berhasil keluar dari sistem pengelola.');
    }
}
