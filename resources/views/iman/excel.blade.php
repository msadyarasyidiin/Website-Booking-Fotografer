<table>
    <thead>
        <tr>
            <th>No.</th>
            <th>Kode Booking</th>
            <th>Pelanggan</th>
            <th>Layanan</th>
            <th>Jadwal Sesi</th>
            <th>Jenis Transaksi</th>
            <th>Nominal (Rp)</th>
            <th>Status</th>
            <th>Tanggal (WIB)</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($payments as $index => $p)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $p->booking ? $p->booking->code() : '#' . $p->booking_id }}</td>
                <td>{{ $p->booking?->user?->name ?? '-' }}</td>
                <td>{{ $p->booking?->name ?? '-' }}</td>
                <td>{{ $p->booking?->slot?->label() ?? '-' }}</td>
                <td>{{ $p->kind }}</td>
                <td>{{ $p->amount }}</td>
                <td>{{ $p->state }}</td>
                <td>{{ $p->created_at?->timezone(config('iman.timezone'))->format('d/m/Y H:i') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
