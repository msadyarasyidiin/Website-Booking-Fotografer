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
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi belum sesuai.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route(auth()->user()->iman_admin ? 'iman.studio' : 'iman.orders'))
            ->with('toast', 'Selamat datang, '.auth()->user()->name.'!');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'string', 'max:25', 'regex:/^(\+?\d[\d\s\-]{7,18})$/'],
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'iman_phone' => BookingFlow::normalizePhone($data['phone']),
        ]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('iman.services'))->with('toast', 'Selamat datang, '.$user->name.'!');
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
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^(\+?\d[\d\s\-]{7,18})$/'],
        ]);
        $user->forceFill([
            'name' => $data['name'],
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
