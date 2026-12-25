@extends('iman.layout')
@section('title', 'Alur & Ketentuan')
@section('content')
    <section class="wrap section">
        <h1>Alur &amp; ketentuan<span class="dot"></span></h1>
        <p class="muted">Panduan lengkap sebelum memesan sesi fotografi dan video bersama IMAN Surabaya.</p>

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3" style="margin-top:20px">
            @foreach ([
                ['01 · Pilih paket & jadwal', 'Pilih paket layanan (Automotive, Outdoor, atau Adventure) dan slot tersedia antara H-3 hingga H-14 WIB. Unggah referensi brief PDF/gambar jika ada.'],
                ['02 · Bayar DP 30%', 'Setelah booking dibuat, slot langsung ditahan untuk Anda. Selesaikan pembayaran DP 30% dalam 30 menit agar slot tidak dilepas otomatis.'],
                ['03 · Persetujuan fotografer', 'Fotografer memeriksa kelayakan lokasi dan jadwal maksimal 6 jam setelah DP berhasil. Jika disetujui, kontak WhatsApp fotografer terbuka di detail pesanan.'],
                ['04 · Sesi pemotretan', 'Sesi dilaksanakan sesuai jadwal WIB. Biaya transportasi, tiket masuk, dan akomodasi di luar paket disepakati langsung bersama fotografer.'],
                ['05 · Pelunasan 70%', 'Setelah sesi selesai ditandai oleh fotografer, pelanggan menyelesaikan pelunasan 70% dan dapat mengunduh invoice PDF kapan saja.'],
                ['06 · Hasil Google Drive', 'Hasil foto/video yang telah disunting dibagikan melalui tautan folder Google Drive ke email Google yang Anda daftarkan saat pemesanan.'],
            ] as [$title, $desc])
                <div class="col">
                    <article class="panel pack">
                        <h3>{{ $title }}</h3>
                        <p>{{ $desc }}</p>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="columns" style="margin-top:28px">
            <article class="panel stack">
                <h2>Kebijakan perubahan jadwal &amp; pembatalan</h2>
                <div class="line"><span>Batal sebelum bayar DP</span><b>Gratis &amp; langsung lepas slot</b></div>
                <div class="line"><span>Ubah jadwal biasa</span><b>Maks. 1x, paling lambat H-2</b></div>
                <div class="line"><span>Cuaca buruk / lokasi ditutup</span><b>Boleh lewat H-2 &amp; tidak potong kuota biasa</b></div>
                <div class="line"><span>Pembatalan &gt; H-7 sesi</span><b>Refund 100% DP</b></div>
                <div class="line"><span>Pembatalan &le; H-7 sesi</span><b>Refund 50% DP</b></div>
                <div class="line"><span>Ditolak / dibatalkan fotografer</span><b>Refund 100% DP</b></div>
                <p class="muted">Pembayaran dapat dilakukan melalui QRIS, Virtual Account bank (BCA, Mandiri, BRI), atau E-Wallet.</p>
            </article>
            <aside class="panel stack">
                <h2>Kontak studio</h2>
                <p>Nomor resmi fotografer IMAN VISUAL Surabaya adalah <a href="{{ $studio->waUrl() }}" target="_blank" rel="noopener"><b>{{ $studio->formattedWhatsapp() }}</b></a>.</p>
                <p class="muted">Anda dapat berkonsultasi langsung lewat WhatsApp atau langsung memilih paket layanan yang tersedia.</p>
                <div class="actions">
                    <a class="pill yellow" href="{{ route('iman.services') }}">Lihat paket layanan <i class="arrow-up" aria-hidden="true"></i></a>
                    <a class="pill dark" href="{{ $studio->waUrl('Halo IMAN VISUAL, saya ingin bertanya tentang sesi foto.') }}" target="_blank" rel="noopener">Hubungi via WhatsApp <i class="arrow-up" aria-hidden="true"></i></a>
                </div>
            </aside>
        </div>
    </section>
@endsection
