<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Fotografi dan film') · IMAN</title>
    {!! (clone app(\Illuminate\Foundation\Vite::class))->useHotFile(public_path('iman.hot'))('src/main.js', 'build-iman') !!}
</head>

<body class="{{ request()->routeIs('iman.home') ? 'is-home' : '' }}">
    @php
        $user = auth()->user();
        $badgeCount = 0;
        if ($user) {
            $badgeCount = $user->iman_admin
                ? \App\Services\Iman\BookingFlow::studioBadgeCount()
                : \App\Services\Iman\BookingFlow::customerBadgeCount($user->id);
        }
        $footerWa = \App\Services\Iman\BookingFlow::formatPhone(config('iman.whatsapp', '6282146663459'));
        $footerWaUrl = 'https://wa.me/6282146663459';
        try {
            $st = \App\Models\Iman\Studio::current();
            $footerWa = $st->formattedWhatsapp();
            $footerWaUrl = $st->waUrl();
        } catch (\Throwable) {
        }
    @endphp
    <a class="skip" href="#utama">Ke konten utama</a>
    <header class="mast">
        <div class="nav-in">
            <a class="wordmark" href="{{ route('iman.home') }}" aria-label="IMAN, beranda">IMAN<span></span></a>
            <nav class="nav-links" aria-label="Menu utama">
                @foreach (['services' => 'Layanan', 'archive' => 'Portofolio', 'faq' => 'Ketentuan'] as $key => $label)
                    <a href="{{ route('iman.' . $key) }}"
                        @if (request()->routeIs('iman.' . $key)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="account">@auth
                    @php($displayUser = $user->iman_username ?: $user->name)
                    <a class="nav-user" href="{{ route('iman.profile') }}" title="Profil akun"
                        @if (request()->routeIs('iman.profile')) aria-current="page" @endif>{{ $displayUser }}</a>
                    <a class="pill yellow"
                        href="{{ route($user->iman_admin ? 'iman.studio' : 'iman.orders') }}">{{ $user->iman_admin ? 'Studio' : 'Pesanan' }}
                        @if ($badgeCount > 0)
                            <span class="badge-pill" aria-label="{{ $badgeCount }} perlu perhatian">{{ $badgeCount }}</span>
                        @endif
                        <i class="arrow-up" aria-hidden="true"></i>
                    </a>
                    <form method="post" action="{{ route('iman.logout') }}"
                        data-confirm="Apakah Anda yakin ingin keluar dari akun?">@csrf<button class="nav-text">Keluar</button></form>
                @else<a class="nav-login" href="{{ route('iman.login') }}">Masuk</a><a class="pill yellow" href="{{ route('iman.form') }}">Pesan
                    sesi <i class="arrow-up" aria-hidden="true"></i></a>@endauth
            </div>
            <button type="button" class="nav-toggle" data-nav-toggle aria-label="Buka menu" aria-expanded="false" aria-controls="mobileNav">
                <span></span><span></span>
            </button>
        </div>
        <div class="nav-drawer" id="mobileNav" hidden>
            <nav aria-label="Menu seluler">
                @foreach (['services' => 'Layanan', 'archive' => 'Portofolio', 'faq' => 'Ketentuan'] as $key => $label)
                    <a href="{{ route('iman.' . $key) }}"
                        @if (request()->routeIs('iman.' . $key)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
                <div class="drawer-divider"></div>
                @auth
                    <a href="{{ route('iman.profile') }}">{{ $user->iman_username ?: $user->name }}</a>
                    <a class="pill yellow" href="{{ route($user->iman_admin ? 'iman.studio' : 'iman.orders') }}">
                        {{ $user->iman_admin ? 'Dashboard Studio' : 'Pesanan Saya' }}
                        @if ($badgeCount > 0)
                            <span class="badge-pill">{{ $badgeCount }}</span>
                        @endif
                    </a>
                    <form method="post" action="{{ route('iman.logout') }}"
                        data-confirm="Apakah Anda yakin ingin keluar dari akun?">@csrf<button class="nav-text">Keluar</button></form>
                @else
                    <a href="{{ route('iman.login') }}">Masuk</a>
                    <a class="pill yellow" href="{{ route('iman.form') }}">Pesan sesi <i class="arrow-up" aria-hidden="true"></i></a>
                @endauth
            </nav>
        </div>
    </header>
    <main id="utama"
        @if (session('ok')) data-flash-ok="{{ session('ok') }}" @endif
        @if (session('toast')) data-flash-toast="{{ session('toast') }}" @endif
        @if (session('toast_error') || $errors->any()) data-flash-error="{{ session('toast_error') ?: $errors->first() }}" @endif>
        @if (session('ok'))
            <div class="notice wrap" role="status">{{ session('ok') }}</div>
        @endif
        @if (session('toast'))
            <div class="notice wrap" role="status">{{ session('toast') }}</div>
        @endif
        @if (session('toast_error'))
            <div class="notice error wrap" role="alert">{{ session('toast_error') }}</div>
        @endif
        @if ($errors->any())
            <div class="notice error wrap" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        @yield('content')
    </main>
    <footer>
        <strong>IMAN<span class="dot"></span></strong>
        <span>IMAN VISUAL · Surabaya · <a href="{{ $footerWaUrl }}" target="_blank" rel="noopener">WA {{ $footerWa }}</a></span>
        <div class="actions">
            <a href="{{ route('iman.faq') }}">Ketentuan</a>
            <a href="{{ route('iman.services') }}">Layanan <i class="arrow-up" aria-hidden="true"></i></a>
        </div>
    </footer>
</body>

</html>
