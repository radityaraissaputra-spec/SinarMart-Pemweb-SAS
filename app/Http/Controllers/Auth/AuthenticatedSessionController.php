<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\PasswordVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, PasswordVerifier $passwords): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'login:' . Str::lower($credentials['username']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan login. Silakan coba lagi nanti.',
            ]);
        }

        $pengguna = Pengguna::where('username', $credentials['username'])->first();

        $valid = $pengguna !== null
            && $pengguna->aktif
            && $passwords->verify($credentials['password'], $pengguna->password_hash);

        if (! $valid) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'username' => 'Username atau password salah.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $perluUpgrade = $passwords->isLegacySha256($pengguna->password_hash);

        Auth::login($pengguna, false);
        $request->session()->regenerate();

        if ($perluUpgrade) {
            $pengguna->forceFill([
                'password_hash' => Hash::make($credentials['password']),
            ])->save();
        }

        return redirect()->intended($pengguna->dashboardRoute());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
