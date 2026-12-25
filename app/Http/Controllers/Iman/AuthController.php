<?php

namespace App\Http\Controllers\Iman;

use App\Models\User;
use App\Services\Iman\BookingFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function form(string $mode = 'masuk')
    {
        return view('iman.login', compact('mode'));
    }

    public function login(Request $request)
    {
        $raw = trim((string) ($request->input('login') ?? $request->input('email')));
        $request->merge(['login' => $raw]);
        $data = $request->validate(['login' => 'required|string|max:255', 'password' => 'required|string']);
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'iman_username';
        $value = $field === 'iman_username' ? strtolower($data['login']) : $data['login'];
        if (! Auth::attempt([$field => $value, 'password' => $data['password']])) {
            throw ValidationException::withMessages(['login' => 'Username/email atau kata sandi belum sesuai.']);
        }
        $request->session()->regenerate();
        $display = auth()->user()->iman_username ?: auth()->user()->name;

        return redirect()->intended(route(auth()->user()->iman_admin ? 'iman.studio' : 'iman.orders'))
            ->with('toast', 'Selamat datang, '.$display.'!');
    }

    public function register(Request $request)
    {
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|string|min:3|max:40|alpha_dash|unique:users,iman_username',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'string', 'max:25', 'regex:/^(\+?\d[\d\s\-]{7,18})$/'],
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'iman_username' => $data['username'],
            'iman_phone' => BookingFlow::normalizePhone($data['phone']),
        ]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('iman.services'))->with('toast', 'Selamat datang, '.$user->iman_username.'!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('iman.home')->with('toast', 'Anda telah keluar dari akun.');
    }

    public function profil(Request $request)
    {
        return view('iman.profil', ['user' => $request->user()]);
    }

    public function updateProfil(Request $request)
    {
        $user = $request->user();
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'string', 'min:3', 'max:40', 'alpha_dash', Rule::unique('users', 'iman_username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^(\+?\d[\d\s\-]{7,18})$/'],
        ]);
        $user->forceFill([
            'name' => $data['name'],
            'iman_username' => $data['username'],
            'email' => $data['email'],
            'iman_phone' => BookingFlow::normalizePhone($data['phone'] ?? null),
        ])->save();

        return to_route('iman.profile')->with('ok', 'Profil berhasil diperbarui.');
    }

    public function updateSandi(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);
        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();

        return to_route('iman.profile')->with('ok', 'Kata sandi berhasil diperbarui.');
    }
}
