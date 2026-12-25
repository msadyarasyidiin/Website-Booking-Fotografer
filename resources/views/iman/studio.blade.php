@extends('iman.layout') @section('title', 'Dashboard studio')
@section('content')<section class="wrap section">
        <div class="section-heading">
            <h1>Dashboard studio<span class="dot"></span></h1>
            <div class="actions">
                <a class="pill soft" href="{{ route('iman.exportExcel') }}">Excel (.xlsx) ↓</a>
                <a class="pill soft" href="{{ route('iman.exportPdf') }}">Laporan PDF ↓</a>
                <a class="pill soft" href="{{ route('iman.export') }}">CSV ↓</a>
            </div>
        </div>
        <div class="stats">
            @foreach (['Booking' => $counts->sum(), 'Menunggu persetujuan' => $counts['Menunggu persetujuan'] ?? 0, 'Sesi selesai' => $counts['Selesai'] ?? 0, 'Pendapatan bersih' => 'Rp' . number_format($cash, 0, ',', '.')] as $label => $value)
                <div class="panel"><small>{{ $label }}</small><b>{{ $value }}</b></div>
            @endforeach
        </div>
        <div class="actions">
            @foreach (['layanan' => 'Kelola layanan', 'foto' => 'Kelola portofolio', 'jadwal' => 'Kelola jadwal'] as $key => $label)
                <a class="pill dark" href="{{ route('iman.manage', $key) }}">{{ $label }} <i class="arrow-up"
                        aria-hidden="true"></i></a>
            @endforeach
            <a class="pill soft" href="{{ route('iman.customers') }}">Daftar pelanggan <i class="arrow-up"
                    aria-hidden="true"></i></a>
        </div>

        <div class="chart-grid" data-chart-url="{{ route('iman.chartData') }}">
            <article class="panel stack">
                <h2>Booking per paket layanan</h2>
                <div class="chart-box"><canvas id="imanServiceChart"></canvas></div>
            </article>
            <article class="panel stack">
                <h2>Distribusi status booking</h2>
                <div class="chart-box"><canvas id="imanStateChart"></canvas></div>
            </article>
        </div>

        <details class="panel settings">
            <summary>Pengaturan studio · Mode {{ $studio->demo ? 'demo' : 'normal' }} · WA {{ $studio->formattedWhatsapp() }}</summary>
            <form class="stack" method="post" action="{{ route('iman.settings') }}">@csrf
                <label>Nomor WhatsApp fotografer<input required name="whatsapp" value="{{ old('whatsapp', $studio->formattedWhatsapp()) }}"
                        placeholder="+62 82146663459"></label>
                <label>Aturan waktu<select name="demo">
                        <option value="0" @selected(!$studio->demo)>Mode normal</option>
                        <option value="1" @selected($studio->demo)>Mode demo · lewati semua batas waktu</option>
                    </select></label>
                <p class="muted">Saat kembali ke mode normal, tenggat asli pesanan berlaku kembali.</p><button
                    class="pill yellow">Simpan pengaturan</button>
            </form>
        </details>

        <div class="section-heading" style="margin-top:24px">
            <h2>Pesanan pelanggan</h2>
            <form class="filter-bar" method="get">
                <label class="sr" for="statusFilter">Filter status</label>
                <select id="statusFilter" name="status" data-status-filter>
                    <option value="">Semua status</option>
                    @foreach (\App\Services\Iman\BookingFlow::ALL_STATES as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <noscript><button class="pill dark">Terapkan</button></noscript>
            </form>
        </div>
        @include('iman.tabel', ['ajaxUrl' => route('iman.studioData')])
</section>@endsection
