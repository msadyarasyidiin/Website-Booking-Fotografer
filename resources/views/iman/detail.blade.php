@extends('iman.layout') @section('title', $b->code())
@section('content')
    @php
        use App\Services\Iman\BookingFlow as F;
        $admin = (bool) auth()->user()->iman_admin;
        $money = fn($amount) => 'Rp' . number_format($amount, 0, ',', '.');
        $approved = in_array($b->state, [F::CONFIRMED, F::SHOOT, F::BILL, F::PAID, F::DONE], true);
        $pending = $b->payments
            ->where('state', 'Pending')
            ->whereIn('kind', ['DP', 'Pelunasan'])
            ->first();
        $canUploadBrief = ! $admin && in_array($b->state, [F::WAIT, F::REVIEW, F::CONFIRMED], true);
    @endphp
    <section class="wrap section">
        <a class="back" href="{{ route($admin ? 'iman.studio' : 'iman.orders') }}">← {{ $admin ? 'Studio' : 'Pesanan saya' }}</a>
        <div class="section-heading">
            <h1>{{ $b->code() }}<span class="dot"></span></h1>
            <div class="actions">
                <a class="pill soft" href="{{ route('iman.invoice', $b) }}">Unduh Invoice PDF ↓</a>
                <span class="state">{{ $b->state }}</span>
            </div>
        </div>
        @if ($studio->demo)
            <p class="flag">Mode demo aktif · Batas waktu dilewati</p>
        @endif
        <div class="columns">
            <div class="stack">
                <article class="panel stack">
                    <h2>{{ $b->name }}</h2>
                    @foreach ([
                        'Pelanggan' => $b->user->name,
                        'WhatsApp pelanggan' => $b->customerPhoneLabel() ?: '-',
                        'Jadwal' => $b->slot->label(),
                        'Lokasi' => $b->location,
                        'Email Google' => $b->drive_email,
                        'Spesifikasi paket' => $b->service ? ($b->service->duration . ' · ' . $b->service->edited_photos . ' · ' . $b->service->turnaround) : '-',
                        'Harga paket' => $money($b->price),
                        'DP 30%' => $money($b->deposit()),
                        'Pelunasan 70%' => $money($b->balance()),
                    ] as $label => $value)
                        <div class="line"><span>{{ $label }}</span><b>{{ $value }}</b></div>
                    @endforeach
                    @if ($b->notes)
                        <p>Catatan pelanggan · {{ $b->notes }}</p>
                    @endif
                    @if ($b->reason)
                        <p>Alasan · {{ $b->reason }}</p>
                    @endif
                    <div class="actions">
                        @if (!$admin && $approved && $studio->whatsapp)
                            <a class="pill dark"
                                href="{{ $studio->waUrl('Halo Iman, saya ingin membahas booking ' . $b->code() . '.') }}"
                                target="_blank" rel="noopener">Hubungi fotografer ({{ $studio->formattedWhatsapp() }}) <i class="arrow-up"
                                    aria-hidden="true"></i></a>
                        @endif
                        @if ($admin && $b->customerWaUrl())
                            <a class="pill dark" href="{{ $b->customerWaUrl() }}" target="_blank" rel="noopener">Hubungi pelanggan via WhatsApp <i class="arrow-up" aria-hidden="true"></i></a>
                        @endif
                        @if ($b->document && $b->state === F::DONE)
                            <a class="pill yellow" href="{{ $b->document }}" target="_blank" rel="noopener">Buka hasil Google Drive
                                <i class="arrow-up" aria-hidden="true"></i></a>
                        @endif
                        @if ($b->brief_path)
                            <a class="pill soft" href="{{ route('iman.brief', $b) }}">Unduh brief ({{ $b->brief_name ?: 'file' }}) ↓</a>
                        @endif
                    </div>
                </article>

                <article class="panel stack">
                    <h2>Transaksi dummy</h2>
                    @forelse($b->payments->sortByDesc('id') as $p)
                        <div class="line">
                            <div><b>{{ $p->kind }} · #{{ $p->id }}</b><small>{{ $p->state }}</small></div>
                            <strong>{{ $money($p->amount) }}</strong>
                        </div>
                    @empty
                        <p>Belum ada transaksi.</p>
                    @endforelse
                </article>

                @if ($b->changes->count())
                    <article class="panel stack">
                        <h2>Riwayat pengajuan</h2>
                        @foreach ($b->changes->sortByDesc('id') as $c)
                            <div class="sub"><b>{{ $c->kind }} · {{ $c->state }}</b>
                                <p>{{ $c->cause }} · {{ $c->reason }}</p>
                                @if ($c->slot)
                                    <p>Usulan jadwal · {{ $c->slot->label() }}</p>
                                @endif
                                @if ($c->kind === 'Pembatalan')
                                    <p>Refund jika disetujui · {{ $money($c->refund) }}</p>
                                @endif
                                @if ($c->reply)
                                    <p>Catatan fotografer · {{ $c->reply }}</p>
                                @endif
                                @if ($admin && $c->state === 'Menunggu')
                                    <form class="stack" method="post" action="{{ route('iman.decide', [$b, $c->id]) }}">@csrf
                                        <label>Catatan keputusan (wajib untuk penolakan)<input name="reply"></label>
                                        <div class="actions"><button name="choice" value="accept"
                                                class="pill yellow">Setujui</button><button name="choice" value="deny"
                                                class="pill soft">Tolak</button></div>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </article>
                @endif

                <article class="panel stack">
                    <h2>Timeline riwayat status</h2>
                    @forelse($b->logs as $log)
                        <div class="timeline-item">
                            <div class="line">
                                <b>{{ $log->title }}</b>
                                <small>{{ $log->created_at->timezone(config('iman.timezone'))->format('d/m/Y H:i') }} WIB</small>
                            </div>
                            <small>Status: {{ $log->state }}@if ($log->actor) · oleh {{ $log->actor->name }}@endif</small>
                            @if ($log->note)
                                <p class="muted" style="margin-top:4px">{{ $log->note }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="muted">Belum ada catatan riwayat.</p>
                    @endforelse
                </article>
            </div>

            <aside class="stack">
                @if (!$admin && in_array($b->state, [F::WAIT, F::BILL]))
                    <article class="panel stack">
                        <h2>{{ $b->state === F::WAIT ? 'Bayar DP' : 'Pelunasan' }}</h2>
                        <p>Simulator pembayaran untuk praktikum. Tidak ada uang yang ditagihkan.</p>
                        @if (!$studio->demo && $b->state === F::WAIT)
                            <small>Mulai atau ulangi DP sebelum
                                {{ $b->created_at->copy()->addMinutes(30)->timezone(config('iman.timezone'))->format('d/m H:i') }}
                                WIB. Transaksi pending tetap menahan slot.</small>
                        @endif
                        @if ($pending)
                            <form class="stack" method="post" action="{{ route('iman.result', [$b, $pending->id]) }}">
                                @csrf<label>Hasil simulasi<select name="result">
                                        <option>Berhasil</option>
                                        <option>Gagal</option>
                                        <option>Pending</option>
                                    </select></label><button class="pill yellow">Terapkan hasil simulasi</button></form>
                        @else<form method="post" action="{{ route('iman.pay', $b) }}">@csrf<input type="hidden" name="kind"
                                    value="{{ $b->state === F::WAIT ? 'DP' : 'Pelunasan' }}"><button class="pill yellow">Mulai pembayaran
                                    dummy <i class="arrow-up" aria-hidden="true"></i></button></form>
                        @endif
                    </article>
                @endif

                @if (!$admin && $b->state === F::WAIT)
                    <article class="panel stack">
                        <h2>Batalkan pesanan</h2>
                        <p class="muted">Salah pilih paket atau jadwal? Anda bisa membatalkan pesanan sebelum membayar DP agar slot langsung dilepas.</p>
                        <form class="stack" method="post" action="{{ route('iman.cancel', $b) }}"
                            data-confirm="Batalkan pesanan ini dan lepaskan jadwal?">@csrf
                            <label>Alasan pembatalan <small>(opsional)</small><input name="reason" maxlength="500"
                                    placeholder="Misal: ingin ganti tanggal atau paket"></label>
                            <button class="pill soft danger">Batalkan pesanan</button>
                        </form>
                    </article>
                @endif

                @if ($canUploadBrief)
                    <article class="panel stack">
                        <h2>Referensi / brief</h2>
                        <p class="muted">Unggah atau ganti file brief (PDF/JPG/PNG/WebP maks. 5 MB). File disimpan privat dan hanya bisa diunduh Anda dan fotografer.</p>
                        <form class="stack" method="post" enctype="multipart/form-data" action="{{ route('iman.uploadBrief', $b) }}">
                            @csrf
                            <label>File brief<input type="file" name="brief" required accept=".pdf,image/jpeg,image/png,image/webp"></label>
                            <button class="pill dark">{{ $b->brief_path ? 'Ganti file brief' : 'Unggah file brief' }}</button>
                        </form>
                    </article>
                @endif

                @if ($b->state === F::REVIEW)
                    <article class="panel stack">
                        <h2>Persetujuan fotografer</h2>
                        @unless ($studio->demo)
                            <p>Batas keputusan {{ $b->decision_due->timezone(config('iman.timezone'))->format('d/m H:i') }} WIB.</p>
                        @endunless
                        @if ($admin)
                            <form class="stack" method="post" action="{{ route('iman.action', $b) }}">@csrf<label>Alasan jika
                                    ditolak<input name="reason"></label>
                                <div class="actions"><button name="action" value="approve" class="pill yellow">Setujui
                                        booking</button><button name="action" value="reject" class="pill soft">Tolak</button></div>
                            </form>
                        @else<p>Kontak WhatsApp fotografer tersedia setelah booking disetujui.</p>
                        @endif
                    </article>
                @endif
                @if ($admin && in_array($b->state, [F::CONFIRMED, F::SHOOT]))
                    <article class="panel stack">
                        <h2>Sesi pemotretan</h2>
                        <form method="post" action="{{ route('iman.action', $b) }}">@csrf
                            <button name="action" value="{{ $b->state === F::SHOOT ? 'finish' : 'start' }}"
                                class="pill yellow">{{ $b->state === F::SHOOT ? 'Tandai sesi selesai' : 'Mulai sesi' }}</button>
                        </form>
                        @if ($b->state === F::CONFIRMED)
                            <details>
                                <summary>Batalkan oleh fotografer</summary>
                                <form class="stack" method="post" action="{{ route('iman.action', $b) }}"
                                    data-confirm="Batalkan sesi dan ajukan refund penuh?">@csrf<input type="hidden" name="action"
                                        value="cancel"><label>Alasan pembatalan<input name="reason" required></label><button
                                        class="pill soft">Batalkan sesi</button></form>
                            </details>
                        @endif
                    </article>
                @endif
                @if (!$admin && $b->state === F::CONFIRMED && !$b->changes->where('state', 'Menunggu')->count())
                    <article class="panel">
                        <h2>Ajukan perubahan</h2>
                        <form class="stack" method="post" action="{{ route('iman.change', $b) }}">@csrf
                            <label>Jenis pengajuan<select name="kind" data-change-kind>
                                    <option>Ubah jadwal</option>
                                    <option>Pembatalan</option>
                                </select></label>
                            <label data-replacement>Slot pengganti<select name="slot_id">
                                    <option value="">Pilih slot</option>
                                    @foreach ($slots as $slot)
                                        <option value="{{ $slot->id }}">{{ $slot->label() }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Kondisi<select name="cause">
                                    <option>Biasa</option>
                                    <option>Cuaca buruk</option>
                                    <option>Lokasi ditutup</option>
                                </select></label>
                            <label>Alasan
                                <textarea name="reason" required></textarea>
                            </label><button class="pill dark">Kirim pengajuan</button>
                        </form>
                    </article>
                @endif
                @if ($admin && in_array($b->state, [F::PAID, F::DONE]))
                    <article class="panel stack">
                        <h2>Hasil dokumentasi</h2>
                        <p>Berikan akses Google Drive kepada <b>{{ $b->drive_email }}</b> terlebih dahulu.</p>
                        <form class="stack" method="post" action="{{ route('iman.document', $b) }}">@csrf<label>Tautan Google
                                Drive<input type="url" name="document" value="{{ old('document', $b->document) }}"
                                    placeholder="https://drive.google.com/drive/folders/…"></label><button class="pill yellow">Simpan
                                tautan</button></form>
                        @if ($b->document)
                            <form method="post" action="{{ route('iman.document', $b) }}" data-confirm="Hapus tautan hasil?">
                                @csrf<button class="link danger">Hapus tautan</button></form>
                        @endif
                    </article>
                @endif
                @php($refund = $b->payments->where('kind', 'Refund')->sortByDesc('id')->first())
                @if ($admin && $refund && $refund->state !== 'Berhasil')
                    <article class="panel stack">
                        <h2>Refund dummy</h2>
                        @if ($refund->state === 'Gagal')
                            <p>Hasil sebelumnya tercatat gagal. Periksa referensi #{{ $refund->id }} sebelum mengulang.</p>
                            <form method="post" action="{{ route('iman.refund', $b) }}">@csrf<button class="pill dark">Ulangi
                                    refund</button></form>
                        @else<form class="stack" method="post" action="{{ route('iman.result', [$b, $refund->id]) }}">
                                @csrf<label>Hasil simulasi refund<select name="result">
                                        <option>Berhasil</option>
                                        <option>Gagal</option>
                                        <option>Pending</option>
                                    </select></label><button class="pill dark">Catat hasil refund</button></form>
                        @endif
                    </article>
                @endif
            </aside>
        </div>
</section>@endsection
