@extends('iman.layout') @section('title', 'Jadwal')
@section('content')<section class="wrap section">
        <h1>Jadwal tersedia<span class="dot"></span></h1>
        <p class="muted">Pilih jam mulai sesi. Semua waktu mengikuti WIB.</p>
        <div class="pack-grid">
            @forelse($slots as $date=>$day)
                <article class="panel">
                    <h3>{{ $date }}</h3>
                    <div class="actions">
                        @foreach ($day as $slot)
                            <a class="pill soft" href="{{ route('iman.form', ['slot' => $slot->id]) }}">{{ $slot->time()->format('H:i') }}
                                <i class="arrow-up" aria-hidden="true"></i></a>
                        @endforeach
                    </div>
            </article>@empty<p>Belum ada slot yang dapat dipesan.</p>
            @endforelse
        </div>
</section>@endsection
