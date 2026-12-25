@extends('iman.layout')
@section('title', 'Daftar pelanggan')
@section('content')
    <section class="wrap section">
        <a class="back" href="{{ route('iman.studio') }}">← Studio</a>
        <h1>Daftar pelanggan<span class="dot"></span></h1>
        <form class="search">
            <input name="q" aria-label="Cari pelanggan" value="{{ $q }}" placeholder="Nama, email, atau nomor WhatsApp">
            <button class="pill dark">Cari</button>
        </form>
        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>WhatsApp</th>
                        <th>Total booking</th>
                        <th>Selesai</th>
                        <th>Terdaftar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $c)
                        @php($waDigits = \App\Services\Iman\BookingFlow::normalizePhone($c->iman_phone))
                        <tr>
                            <td><b>{{ $c->name }}</b></td>
                            <td>{{ $c->email }}</td>
                            <td>
                                @if ($waDigits)
                                    <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener">{{ \App\Services\Iman\BookingFlow::formatPhone($waDigits) }}</a>
                                @else
                                    <span class="muted">-</span>
                                @endif
                            </td>
                            <td>{{ $c->bookings_count }}</td>
                            <td>{{ $c->completed_count }}</td>
                            <td>{{ $c->created_at?->timezone(config('iman.timezone'))->format('d/m/Y') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">Belum ada akun pelanggan terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('iman.paging', ['list' => $customers])
    </section>
@endsection
