<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    // ---------- Pengguna ----------
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required']);

        if (! Auth::attempt($cred, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()
            ->intended(Auth::user()->isAdmin() ? route('admin.dashboard') : '/')
            ->with('toast', 'Halo, '.Auth::user()->firstName().'!');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'email' => 'required|email|max:120|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/')->with('toast', 'Akun dibuat. Selamat datang, '.$user->firstName().'!');
    }

    public function googleRedirect()
    {
        if (! config('services.google.client_id')) {
            return redirect()->route('login')->with('toast', 'Login Google belum dikonfigurasi.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function googleCallback(Request $request)
    {
        try {
            $g = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->with('toast', 'Login Google dibatalkan.');
        }

        $user = User::firstOrNew(['email' => $g->getEmail()]);
        $user->fill(['name' => $user->name ?: ($g->getName() ?: $g->getEmail()), 'google_id' => $g->getId(), 'avatar' => $g->getAvatar()])->save();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()
            ->intended($user->isAdmin() ? route('admin.dashboard') : '/')
            ->with('toast', 'Halo, '.$user->firstName().'!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('toast', 'Kamu sudah keluar.');
    }
}
