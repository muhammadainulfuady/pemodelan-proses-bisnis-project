<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $accounts = User::with('mahasiswaProfile')
            ->orderByRaw("CASE role WHEN 'mahasiswa' THEN 1 WHEN 'pimpinan_akademik' THEN 2 WHEN 'dpa' THEN 3 WHEN 'kaprodi' THEN 4 WHEN 'dekan' THEN 5 WHEN 'admin_siakad' THEN 6 WHEN 'kepala_bakk' THEN 7 ELSE 8 END")
            ->orderBy('id')
            ->get();

        return view('auth.login', compact('accounts'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withErrors(['email' => 'Email atau kata sandi tidak valid.'])
            ->onlyInput('email');
    }

    public function switchRole(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', "Aktif sebagai {$user->name} ({$user->roleLabel()}).");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Sesi Anda telah diakhiri.');
    }
}
