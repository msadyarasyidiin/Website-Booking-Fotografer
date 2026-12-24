@extends('iman.layout') @section('title', 'Portofolio')
@section('content')<section class="wrap section">
        <h1>Portofolio<span class="dot"></span></h1>
        <form class="search"><input name="q" aria-label="Cari foto" value="{{ $q }}" placeholder="Cari judul foto"><select
                name="category" aria-label="Kategori">
                <option value="">Semua kategori</option>
                @foreach (config('iman.categories') as $cat)
                    <option @selected($category === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <button class="pill dark">Cari</button>
        </form>
        <div class="archive">
            @forelse($photos as $p)
                <button data-photo="{{ $p->url() }}" data-title="{{ $p->title }}"><img loading="lazy"
                        src="{{ $p->url() }}"
                    alt="{{ $p->title }}"><small>{{ $p->category }}</small><strong>{{ $p->title }}</strong></button>@empty
                <p>Foto tidak ditemukan.</p>
            @endforelse
        </div>
        @include('iman.paging', ['list' => $photos])
</section>@endsection
