<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        $demoAccounts = [
            ['admin@vulntrack.com', 'Admin'],
            ['analyst@vulntrack.com', 'Analyst'],
            ['dev@vulntrack.com', 'Developer'],
        ];

        return view('auth.login', compact('demoAccounts'));
    }

    public function login(Request $request): RedirectResponse
    {
        $throttleKey = 'login:' . $request->ip() . ':' . strtolower(trim((string) $request->input('email', '')));

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->with('login_error', "Terlalu banyak percobaan gagal. Coba lagi dalam {$seconds} detik.");
        }

        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        if ($email !== '' && $password !== '' && Auth::attempt([
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ])) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('toast', [
                    'type' => 'success',
                    'message' => 'Selamat datang, ' . Auth::user()->name . '.',
                ]);
        }

        RateLimiter::hit($throttleKey, 60);

        return back()
            ->withInput($request->only('email'))
            ->with('login_error', 'Email atau kata sandi tidak sesuai.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('toast', [
                'type' => 'info',
                'message' => 'Anda telah berhasil logout.',
            ]);
    }
}
