<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function index(): View
    {
        return view('pages.auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:4096'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = Str::lower($credentials['email']);

        $key = 'admin-login:' . hash(
            'sha256',
            $email . '|' . $request->ip()
        );

        // Maksimal 5 percobaan login yang gagal.
        if (RateLimiter::tooManyAttempts($key, 5)) {

            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan. Coba kembali dalam {$seconds} detik.",
            ])->withInput($request->only('email', 'remember'));
        }

        // Hanya administrator yang dapat login.
        $authenticated = Auth::attempt([
            'email' => $email,
            'password' => $credentials['password'],
            'is_admin' => true,
        ], $request->boolean('remember'));

        if (! $authenticated) {

            RateLimiter::hit($key, 60);

            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ])->withInput($request->only('email', 'remember'));
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Berhasil masuk ke Panel Admin.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda berhasil keluar dari akun.');
    }
}
