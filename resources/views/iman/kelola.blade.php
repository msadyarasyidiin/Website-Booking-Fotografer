@extends('iman.layout') @section('title', 'Kelola ' . $type)
@section('content')<section class="wrap section">
        <a class="back" href="{{ route('iman.studio') }}">← Studio</a>
        <h1>Kelola {{ $type }}<span class="dot"></span></h1>
        <div class="columns">
            <div class="table-box">
                <table>
                    <thead>
                        <tr>
                            <th>{{ ucfirst($type) }}</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td>
                                    @if ($type === 'foto')
                                        <img class="thumb" src="{{ $item->url() }}" alt="">{{ $item->title }}
                                    @elseif($type === 'jadwal')
                                        {{ $item->label() }}
                                    @else
                                        <b>{{ $item->name }}</b>
                                        <small>{{ $item->category }} · Rp{{ number_format($item->price, 0, ',', '.') }} · {{ $item->duration }} · {{ $item->edited_photos }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="actions"><a
                                            href="{{ route('iman.manage', [$type, 'edit' => $item->id, 'page' => $items->currentPage()]) }}">Ubah</a>
                                        <form method="post" action="{{ route('iman.remove', [$type, $item->id]) }}"
                                            data-confirm="Hapus data ini?">@csrf @method('DELETE')<button
                                                class="link danger">Hapus</button></form>
                                    </div>
                                </td>
                        </tr>@empty<tr>
                                <td colspan="2">Belum ada data.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>@include('iman.paging', ['list' => $items])
            </div>
            <div class="stack">
                <form class="panel stack" method="post" enctype="multipart/form-data"
                    action="{{ route('iman.save', [$type, $editing->id]) }}">@csrf
                    <h2>{{ $editing->exists ? 'Ubah' : 'Tambah' }} {{ $type }}</h2>
                    @if ($type === 'jadwal')<label>Mulai sesi (WIB)<input type="datetime-local"
                                required name="starts_at"
                                value="{{ old('starts_at', $editing->exists ? $editing->time()->format('Y-m-d\TH:i') : '') }}"></label>
                    @else
                        @php($field = $type === 'foto' ? 'title' : 'name')
                        <label>{{ $type === 'foto' ? 'Judul foto' : 'Nama layanan' }}<input required name="{{ $field }}"
                                value="{{ old($field, $editing->$field) }}"></label>
                        <label>Kategori<select name="category">
                                @foreach (config('iman.categories') as $cat)
                                    <option @selected(old('category', $editing->category) === $cat)>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </label>
                        @if ($type === 'foto')
                            <label>Foto (JPG, PNG, WebP · maks. 5 MB)<input type="file" name="image"
                                    accept="image/jpeg,image/png,image/webp" @required(!$editing->exists)></label>
                        @else
                            <label>Harga paket (Rp)<input type="number" name="price" min="1000" required
                                    value="{{ old('price', $editing->price) }}"></label>
                            <label>Durasi sesi<input required name="duration" maxlength="60"
                                    value="{{ old('duration', $editing->duration ?: '2 jam') }}" placeholder="Misal: 2 jam"></label>
                            <label>Output hasil (foto/video)<input required name="edited_photos" maxlength="80"
                                    value="{{ old('edited_photos', $editing->edited_photos ?: '25 foto edited') }}" placeholder="Misal: 30 foto edited"></label>
                            <label>Estimasi waktu pengerjaan<input required name="turnaround" maxlength="60"
                                    value="{{ old('turnaround', $editing->turnaround ?: '3–5 hari kerja') }}" placeholder="Misal: 3–5 hari kerja"></label>
                            <label>Deskripsi
                                <textarea required name="description">{{ old('description', $editing->description) }}</textarea>
                            </label>
                        @endif
                    @endif
                    <button class="pill yellow">Simpan</button>
                    @if ($editing->exists)
                        <a href="{{ route('iman.manage', $type) }}">Batal mengubah</a>
                    @endif
                </form>

                @if ($type === 'jadwal')
                    <form class="panel stack" method="post" action="{{ route('iman.bulkSlots') }}">@csrf
                        <h2>Generate slot massal</h2>
                        <p class="muted">Buat banyak slot sekaligus (maks. 60 hari). Slot yang sudah ada otomatis dilewati.</p>
                        <label>Tanggal mulai<input type="date" name="start_date" required
                                value="{{ old('start_date', now(config('iman.timezone'))->addDays(3)->format('Y-m-d')) }}"></label>
                        <label>Tanggal selesai<input type="date" name="end_date" required
                                value="{{ old('end_date', now(config('iman.timezone'))->addDays(14)->format('Y-m-d')) }}"></label>
                        <label>Jam sesi WIB (pisahkan koma)<input name="times" required
                                value="{{ old('times', '08:00, 13:00') }}" placeholder="08:00, 13:00"></label>
                        <button class="pill dark">Generate slot</button>
                    </form>
                @endif
            </div>
        </div>
</section>@endsection
