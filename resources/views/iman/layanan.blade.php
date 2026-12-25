@extends('iman.layout') @section('title', 'Layanan')
@section('content')<section class="wrap section">
        <h1>Layanan<span class="dot"></span></h1>
        <form class="search" method="get"><label class="sr" for="q">Cari layanan</label><input id="q" name="q"
                value="{{ $q }}" placeholder="Cari layanan atau kategori"><button class="pill dark">Cari</button></form>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
            @forelse($items as $s)
                <div class="col">
                    <article class="panel pack"><small>{{ $s->category }}</small>
                        <h2>{{ $s->name }}</h2>
                        <p>{{ $s->description }}</p>
                        <ul class="specs">
                            <li><span>Durasi</span><b>{{ $s->duration }}</b></li>
                            <li><span>Output</span><b>{{ $s->edited_photos }}</b></li>
                            <li><span>Estimasi selesai</span><b>{{ $s->turnaround }}</b></li>
                        </ul>
                        <div><strong>Rp{{ number_format($s->price, 0, ',', '.') }}</strong><a class="pill yellow"
                                href="{{ route('iman.form', ['service' => $s->id]) }}">Pesan sesi <i class="arrow-up"
                                    aria-hidden="true"></i></a></div>
                    </article>
            </div>@empty<p>Layanan tidak ditemukan.</p>
            @endforelse
        </div>
</section>@endsection
