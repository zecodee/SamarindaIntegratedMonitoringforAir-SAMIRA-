<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman masuk panel admin.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        /*
        | Statistik ringan untuk panel kiri halaman masuk — memberi
        | gambaran kondisi sistem tanpa membuka data rinci.
        */
        $stats = [
            'devices' => \App\Models\Device::count(),
            'locations' => \App\Models\Location::count(),
            'readings' => \App\Models\SensorReading::count(),
            'last_update' => \App\Models\SensorReading::max('recorded_at'),
        ];

        return view('admin.auth.login', [
            'stats' => $stats,
            'institute' => \App\Models\Setting::get('institute', 'Tim Riset SAMIRA'),
        ]);
    }

    /**
     * Proses percobaan masuk.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = strtolower((string) $request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withFlashError("Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.")
                ->withInput($request->only('email'));
        }

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withFlashError('Email atau kata sandi tidak sesuai.')
                ->withInput($request->only('email'));
        }

        /*
        | SAMIRA hanya mengenal peran admin. Akun dengan peran lain
        | (mis. sisa data lama) langsung dikeluarkan kembali.
        */
        if (Auth::user()->role !== \App\Models\User::ROLE_ADMIN) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            RateLimiter::hit($throttleKey, 60);

            return redirect()
                ->route('admin.login')
                ->withFlashError('Akun ini tidak memiliki akses ke panel admin SAMIRA.')
                ->withInput($request->only('email'));
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        return redirect()
            ->intended(route('admin.dashboard'))
            ->withFlashSuccess('Selamat datang kembali, ' . Auth::user()->name . '.');
    }

    /**
     * Keluar dari panel admin.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->withFlashSuccess('Anda telah keluar dari panel admin.');
    }
}
