{{-- Pages of a list on the redesigned pages: $recipes->links('pagination.kitchen') --}}
@if($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-center gap-x-5 gap-y-3 text-base" aria-label="Halaman">
        @if(!$paginator->onFirstPage())<a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="home-pill">Sebelumnya</a>@endif
        <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next" class="home-pill">Berikutnya</a>@endif
    </nav>
@endif
