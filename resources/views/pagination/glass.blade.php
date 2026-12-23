{{-- Pages of a list on a blue page: $recipes->links('pagination.glass') --}}
@if($paginator->hasPages())
    <nav class="mt-[52px] flex flex-wrap items-center justify-center gap-x-5 gap-y-3 text-base" aria-label="Halaman">
        @if(!$paginator->onFirstPage())<a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="glass-pill glass-link"><x-glass-layers />Sebelumnya</a>@endif
        <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next" class="glass-pill glass-link"><x-glass-layers />Berikutnya</a>@endif
    </nav>
@endif
