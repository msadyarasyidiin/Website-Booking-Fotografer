@extends('iman.layout') @section('title', 'Pesanan saya')
@section('content')<section class="wrap section">
        <div class="section-heading">
            <h1>Pesanan saya<span class="dot"></span></h1>
            <div class="actions">
                <a class="pill soft" href="{{ route('iman.profile') }}">Profil saya</a>
                <a class="pill yellow" href="{{ route('iman.form') }}">Pesan sesi <i class="arrow-up"
                        aria-hidden="true"></i></a>
            </div>
        </div>
        <form class="filter-bar" method="get" style="margin-bottom:16px">
            <label class="sr" for="statusFilter">Filter status</label>
            <select id="statusFilter" name="status" data-status-filter>
                <option value="">Semua status</option>
                @foreach (\App\Services\Iman\BookingFlow::ALL_STATES as $st)
                    <option value="{{ $st }}" @selected(($status ?? '') === $st)>{{ $st }}</option>
                @endforeach
            </select>
            <noscript><button class="pill dark">Terapkan</button></noscript>
        </form>
        @include('iman.tabel', ['ajaxUrl' => route('iman.ordersData')])
</section>@endsection
