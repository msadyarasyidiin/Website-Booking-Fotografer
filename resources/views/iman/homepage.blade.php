@extends('iman.layout')
@section('content')
    @php($slides = $photos->values())
    <section class="hero" data-hero-swipe>
        @foreach ($slides as $p)
            <div class="scene {{ $loop->first ? 'is-active' : '' }}" style="--scene:url('{{ $p->url() }}')" data-slide
                role="img" aria-label="{{ $p->title }}" aria-hidden="{{ $loop->first ? 'false' : 'true' }}"><img
                    src="{{ $p->url() }}" alt="{{ $p->title }}" draggable="false"
                    @unless ($loop->first) loading="lazy" @endunless></div>
        @endforeach
        <div class="hero-shade"></div>
        <div class="hero-inner">
            <p>IMAN VISUAL · Surabaya</p>
            <h1>Beyond the<br>ordinary<span class="dot"></span></h1>
            <div class="actions"><a class="pill yellow" href="{{ route('iman.services') }}">Lihat layanan <i class="arrow-up"
                        aria-hidden="true"></i></a><a class="pill glass" href="{{ route('iman.archive') }}">Lihat portofolio</a></div>
        </div>
        @if ($slides->count() > 1)
            <div class="hero-pager">
                <span data-caption aria-live="polite">{{ $slides->first()->title }}</span>
                <div class="hero-dots" role="tablist" aria-label="Pilih foto unggulan">
                    @foreach ($slides as $p)
                        <button type="button" class="hero-dot {{ $loop->first ? 'is-active' : '' }}"
                            data-dot="{{ $loop->index }}" aria-label="Foto {{ $loop->iteration }}: {{ $p->title }}"></button>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
    <section class="gallery-section">
        <div class="section-heading">
            <h2>Pilihan karya</h2><a href="{{ route('iman.archive') }}">Semua karya <i class="arrow-up" aria-hidden="true"></i></a>
        </div>
        <div class="collection">
            @foreach (config('iman.categories') as $cat)
                @if ($photos->has($cat))
                    <a class="hover-card" href="{{ route('iman.archive', ['category' => $cat]) }}">
                        <img src="{{ $photos[$cat]->url() }}" alt="{{ $photos[$cat]->title }}">
                        <div class="card-body">
                            <strong>{{ $cat }}</strong>
                            <small>{{ $photos[$cat]->title }}</small>
                        </div>
                    </a>
                @endif
            @endforeach
        </div>
    </section>
@endsection
