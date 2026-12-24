@extends('iman.layout') @section('title', 'Pesan sesi')
@section('content')<section class="wrap section">
        <h1>Pesan sesi<span class="dot"></span></h1>
        <div class="status-bar" aria-label="Tahapan pemesanan: Pilih Jadwal">
            <div class="status-track"><div class="status-fill" style="width:14%"></div></div>
            <div class="status-labels">
                <span class="is-active">Pilih Jadwal</span>
                <span>DP 30%</span>
                <span>Persetujuan</span>
                <span>Terjadwal</span>
                <span>Sesi Foto</span>
                <span>Pelunasan</span>
                <span>Selesai</span>
            </div>
        </div>
        @if ($studio->demo)
            <p class="flag">Mode demo aktif · Batas waktu dilewati</p>
        @endif
        @if ($services->isEmpty() || $slots->isEmpty())
            <p>Belum ada paket atau slot yang dapat dipesan.</p>
        @else
            <form class="columns" method="post" enctype="multipart/form-data" action="{{ route('iman.store') }}">@csrf
                <div class="panel stack"><label>Paket layanan<select name="service_id" data-pack required>
                            @foreach ($services as $s)
                                <option value="{{ $s->id }}" data-price="{{ $s->price }}"
                                    data-duration="{{ $s->duration }}" data-output="{{ $s->edited_photos }}"
                                    data-turnaround="{{ $s->turnaround }}"
                                    @selected(old('service_id', request('service')) == $s->id)>
                                    {{ $s->name }} · Rp{{ number_format($s->price, 0, ',', '.') }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Jadwal sesi<select required name="slot_id">
                            @foreach ($slots as $slot)
                                <option value="{{ $slot->id }}" @selected(old('slot_id', request('slot')) == $slot->id)>{{ $slot->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Lokasi pemotretan<input name="location" required maxlength="255" value="{{ old('location') }}"
                            placeholder="Nama lokasi dan kota"></label>
                    <label>Nomor WhatsApp / HP pelanggan<input required name="customer_phone" type="tel"
                            value="{{ old('customer_phone', auth()->user()->iman_phone ? \App\Services\Iman\BookingFlow::formatPhone(auth()->user()->iman_phone) : '') }}"
                            placeholder="0812... atau +62 812..."></label>
                    <label>Email akun Google untuk hasil foto<input required name="drive_email" type="email"
                            value="{{ old('drive_email', auth()->user()->email) }}"></label>
                    <label>Referensi / brief pemotretan <small>(opsional · PDF/JPG/PNG/WebP maks. 5 MB, disimpan privat)</small>
                        <input type="file" name="brief" accept=".pdf,image/jpeg,image/png,image/webp">
                    </label>
                    <label>Catatan untuk fotografer <small>(opsional)</small>
                        <textarea name="notes" maxlength="2000">{{ old('notes') }}</textarea>
                    </label>
                </div>
                <aside class="panel stack">
                    <h2>Ringkasan paket &amp; biaya</h2>
                    <div class="line"><span>Durasi sesi</span><b data-duration>-</b></div>
                    <div class="line"><span>Output hasil</span><b data-output>-</b></div>
                    <div class="line"><span>Estimasi pengerjaan</span><b data-turnaround>-</b></div>
                    <div class="line"><span>DP 30%</span><b data-dp></b></div>
                    <div class="line"><span>Pelunasan 70%</span><b data-balance></b></div>
                    <p class="muted">Pembayaran bertahap (DP 30% &amp; pelunasan 70%). Biaya transportasi, tiket, dan akomodasi disepakati terpisah. Lihat <a href="{{ route('iman.faq') }}">Ketentuan lengkap</a>.</p>
                    @unless ($studio->demo)
                        <p class="muted">Mulai pembayaran DP dalam 30 menit sejak booking dibuat.</p>
                    @endunless
                    <button class="pill yellow">Buat booking <i class="arrow-up" aria-hidden="true"></i></button>
                </aside>
            </form>
        @endif
</section>@endsection
