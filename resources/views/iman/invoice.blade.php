<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $b->code() }} · IMAN</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #181917; margin: 20px; }
        .head { border-bottom: 2px solid #181917; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 24px; font-weight: bold; letter-spacing: -1px; }
        .dot { color: #d4a600; }
        .muted { color: #555; font-size: 11px; }
        .badge { display: inline-block; padding: 4px 10px; background: #fbf1b8; font-weight: bold; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cfcfca; padding: 7px 9px; text-align: left; }
        th { background: #f3f2ec; }
        .right { text-align: right; }
        .meta td { border: 0; padding: 3px 0; }
    </style>
</head>
<body>
    @php($money = fn($v) => 'Rp' . number_format($v, 0, ',', '.'))
    <div class="head">
        <div class="brand">IMAN<span class="dot">.</span></div>
        <div class="muted">Fotografi &amp; Film Independen · Surabaya · WhatsApp {{ $studio->formattedWhatsapp() }}</div>
    </div>

    <table class="meta">
        <tr>
            <td><strong>Invoice Booking:</strong> {{ $b->code() }}</td>
            <td class="right"><span class="badge">{{ $b->state }}</span></td>
        </tr>
        <tr>
            <td><strong>Pelanggan:</strong> {{ $b->user->name }} ({{ $b->user->email }})</td>
            <td class="right"><strong>Dicetak:</strong> {{ now(config('iman.timezone'))->format('d/m/Y H:i') }} WIB</td>
        </tr>
        <tr>
            <td><strong>WhatsApp Pelanggan:</strong> {{ $b->customerPhoneLabel() ?: '-' }}</td>
            <td class="right"><strong>Email Google Drive:</strong> {{ $b->drive_email }}</td>
        </tr>
    </table>

    <h3>Detail Pemesanan</h3>
    <table>
        <thead>
            <tr>
                <th>Paket Layanan</th>
                <th>Jadwal Sesi</th>
                <th>Lokasi</th>
                <th class="right">Harga Paket</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>{{ $b->name }}</strong>
                    @if ($b->service)
                        <div class="muted">{{ $b->service->duration }} · {{ $b->service->edited_photos }} · {{ $b->service->turnaround }}</div>
                    @endif
                </td>
                <td>{{ $b->slot->label() }}</td>
                <td>{{ $b->location }}</td>
                <td class="right">{{ $money($b->price) }}</td>
            </tr>
            <tr>
                <td colspan="3"><strong>DP 30%</strong></td>
                <td class="right">{{ $money($b->deposit()) }}</td>
            </tr>
            <tr>
                <td colspan="3"><strong>Pelunasan 70%</strong></td>
                <td class="right">{{ $money($b->balance()) }}</td>
            </tr>
        </tbody>
    </table>

    <h3>Riwayat Transaksi (Simulasi)</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Jenis</th>
                <th>Status</th>
                <th>Waktu (WIB)</th>
                <th class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($b->payments as $p)
                <tr>
                    <td>#{{ $p->id }}</td>
                    <td>{{ $p->kind }}</td>
                    <td>{{ $p->state }}</td>
                    <td>{{ $p->created_at?->timezone(config('iman.timezone'))->format('d/m/Y H:i') }}</td>
                    <td class="right">{{ $money($p->amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Belum ada transaksi tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted" style="margin-top:20px">
        Catatan: Pembayaran menggunakan simulator lokal proyek PAW. Biaya transportasi, tiket masuk, dan akomodasi disepakati terpisah bersama fotografer.
    </p>
</body>
</html>
