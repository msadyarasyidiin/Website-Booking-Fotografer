@extends('iman.layout')
@section('title', $mode === 'daftar' ? 'Daftar' : 'Masuk')
@section('content') @php($signup = $mode === 'daftar')
    <div class="auth-shell">
        <section class="auth-card">
            <h1>{{ $signup ? 'Daftar' : 'Masuk' }}<span class="dot"></span></h1>
            <form class="stack" method="post" action="{{ route($signup ? 'iman.signup' : 'iman.signin') }}">@csrf
                @if ($signup)
                    <label>Nama lengkap<input required name="name" autocomplete="name" value="{{ old('name') }}"></label>
                    <label>Username<input required name="username" autocomplete="username" minlength="3" maxlength="40"
                            value="{{ old('username') }}" placeholder="contoh: dimas_p"></label>
                    <label>Email<input required name="email" type="email" autocomplete="email" value="{{ old('email') }}"></label>
                    <label>Nomor WhatsApp / HP<input required name="phone" type="tel" autocomplete="tel"
                            value="{{ old('phone') }}" placeholder="0812... atau +62 812..."></label>
                @else
                    <label>Username atau Email<input required name="login" autocomplete="username"
                            value="{{ old('login') }}" placeholder="Masukkan username atau email"></label>
                @endif
                <label>Kata sandi<input required type="password" name="password"
                        autocomplete="{{ $signup ? 'new-password' : 'current-password' }}"
                        @if ($signup) minlength="8" @endif></label>
                @if ($signup)
                    <label>Ulangi kata sandi<input required name="password_confirmation" type="password"
                            autocomplete="new-password"></label>
                @endif
                <button class="pill yellow">{{ $signup ? 'Buat akun' : 'Masuk' }} <i class="arrow-up" aria-hidden="true"></i></button>
            </form>
            <p>{{ $signup ? 'Sudah punya akun?' : 'Belum punya akun?' }} <a
                    href="{{ route($signup ? 'iman.login' : 'iman.register') }}">{{ $signup ? 'Masuk' : 'Daftar' }}</a></p>
        </section>
        <div class="auth-image" aria-hidden="true"></div>
    </div>
@endsection
