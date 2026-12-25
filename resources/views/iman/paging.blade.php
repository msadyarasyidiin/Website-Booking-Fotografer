@if ($list->hasPages())
    <nav class="pages" aria-label="Halaman data">
        @if ($list->previousPageUrl())
            <a class="pill soft" href="{{ $list->previousPageUrl() }}">← Sebelumnya</a>
        @endif
        <span>{{ $list->currentPage() }} / {{ $list->lastPage() }}</span>
        @if ($list->nextPageUrl())
            <a class="pill soft" href="{{ $list->nextPageUrl() }}">Berikutnya →</a>
        @endif
    </nav>
@endif
