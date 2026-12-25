@extends('iman.layout')
@section('title', 'Profil akun')
@section('content')
    <section class="wrap section">
        <a class="back" href="{{ route($user->iman_admin ? 'iman.studio' : 'iman.orders') }}">← {{ $user->iman_admin ? 'Dashboard studio' : 'Pesanan saya' }}</a>
        <h1>Profil akun<span class="dot"></span></h1>
        <div class="columns">
            <form class="panel stack" method="post" action="{{ route('iman.profile.update') }}">
                @csrf
                <h2>Data diri</h2>
                <label>Nama lengkap
                    <input required name="name" value="{{ old('name', $user->name) }}">
                </label>
                <label>Username
                    <input required name="username" minlength="3" maxlength="40"
                        value="{{ old('username', $user->iman_username) }}" placeholder="contoh: dimas_p">
                </label>
                <label>Email
                    <input required type="email" name="email" value="{{ old('email', $user->email) }}">
                </label>
                <label>Nomor WhatsApp / HP
                    <input type="tel" name="phone" value="{{ old('phone', $user->iman_phone ? \App\Services\Iman\BookingFlow::formatPhone($user->iman_phone) : '') }}"
                        placeholder="+62 812... atau 0812...">
                </label>
                <button class="pill yellow">Simpan profil</button>
            </form>
            <form class="panel stack" method="post" action="{{ route('iman.profile.password') }}"
                data-confirm="Apakah Anda yakin ingin mengubah kata sandi?">
                @csrf
                <h2>Ubah kata sandi</h2>
                <label>Kata sandi saat ini
                    <input required type="password" name="current_password" autocomplete="current-password">
                </label>
                <label>Kata sandi baru (minimal 8 karakter)
                    <input required type="password" name="password" minlength="8" autocomplete="new-password">
                </label>
                <label>Ulangi kata sandi baru
                    <input required type="password" name="password_confirmation" minlength="8" autocomplete="new-password">
                </label>
                <button class="pill dark">Perbarui kata sandi</button>
            </form>
        </div>
    </section>
@endsection
