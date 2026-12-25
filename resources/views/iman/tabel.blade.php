@php($isAdmin = (bool) auth()->user()->iman_admin)
<div class="table-box dt-shell">
    <table id="imanOrdersTable" class="table table-hover mb-0"
        data-ajax="{{ $ajaxUrl ?? '' }}" data-admin="{{ $isAdmin ? '1' : '0' }}">
        <thead>
            <tr>
                <th>ID</th>
                <th>Booking</th>
                @if ($isAdmin)
                    <th>Pelanggan</th>
                @endif
                <th>Layanan</th>
                <th>Jadwal (WIB)</th>
                <th>Harga</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $o)
                <tr>
                    <td>{{ $o->id }}</td>
                    <td><a href="{{ route('iman.detail', $o) }}">{{ $o->code() }} <i class="arrow-up" aria-hidden="true"></i></a></td>
                    @if ($isAdmin)
                        <td>{{ $o->user->name }}</td>
                    @endif
                    <td>{{ $o->name }}</td>
                    <td>{{ $o->slot->label() }}</td>
                    <td>Rp{{ number_format($o->price, 0, ',', '.') }}</td>
                    <td><span class="state">{{ $o->state }}</span></td>
                    <td><a class="link" href="{{ route('iman.detail', $o) }}">{{ $isAdmin ? 'Kelola' : 'Detail' }}</a> · <a class="link" href="{{ route('iman.invoice', $o) }}">PDF</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<noscript>@include('iman.paging', ['list' => $orders])</noscript>
