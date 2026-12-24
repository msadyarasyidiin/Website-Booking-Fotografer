<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Studio IMAN</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #181917; margin: 18px; }
        h1 { margin: 0 0 4px; font-size: 20px; }
        .muted { color: #555; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background: #f3f2ec; }
        .right { text-align: right; }
        .summary td { font-weight: bold; }
    </style>
</head>
<body>
    @php($money = fn($v) => 'Rp' . number_format($v, 0, ',', '.'))
    <h1>Laporan Pemesanan Studio IMAN</h1>
    <div class="muted">Surabaya · WA {{ $studio->formattedWhatsapp() }} · Dicetak {{ now(config('iman.timezone'))->format('d/m/Y H:i') }} WIB</div>

    <table class="summary">
        <tr>
            <td>Total Booking: {{ $counts->sum() }}</td>
            <td>Menunggu Persetujuan: {{ $counts['Menunggu persetujuan'] ?? 0 }}</td>
            <td>Sesi Selesai: {{ $counts['Selesai'] ?? 0 }}</td>
            <td>Pendapatan Bersih: {{ $money($cash) }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th>Layanan</th>
                <th>Jadwal (WIB)</th>
                <th>Status</th>
                <th class="right">Harga</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $i => $o)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $o->code() }}</td>
                    <td>{{ $o->user?->name ?? '-' }}</td>
                    <td>{{ $o->name }}</td>
                    <td>{{ $o->slot?->label() ?? '-' }}</td>
                    <td>{{ $o->state }}</td>
                    <td class="right">{{ $money($o->price) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">Belum ada data pemesanan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
