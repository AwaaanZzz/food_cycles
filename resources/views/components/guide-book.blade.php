{{-- The guide as a recipe book: a cover, and per subject a picture on the left and the text on the right.
     Leaf n has the text of subject n - 1 on its front and the picture of subject n on its back; the last text is under all leaves.
     Phones see the same pages as cards beside each other. Opened with $store.app.openDemo.
     Behaviour: resources/js/guide-book.js, styles: resources/css/windows.css --}}
@php
    $tabs = ['Stok', 'Resep', 'Masak', 'Seminggu'];
    $last = count($tabs) - 1;
@endphp
<dialog class="kitchen window guide" x-data="guideBook({{ count($tabs) }})" x-effect="show($store.app.openDemo)" @close="closed()" @click.self="$el.close()"
        @keydown.right="go(page + 1)" @keydown.left="go(page - 1)" aria-label="Panduan FoodCycle">
    <div class="book" :data-open="page >= 0">
        <div class="book-tabs" role="tablist" aria-label="Isi panduan">
            @foreach($tabs as $i => $tab)
                <button type="button" role="tab" @click="go({{ $i }})" aria-selected="false" :aria-selected="page === {{ $i }} ? 'true' : 'false'">{{ $tab }}</button>
            @endforeach
        </div>
        <button type="button" class="window-close" @click="$root.close()" aria-label="Tutup panduan"><x-icon d="M5 5l14 14M19 5L5 19" :width="2.4" class="size-5!" /></button>

        <div class="book-pages" x-ref="pages" @scroll.passive.debounce.80ms="look()">
            <div class="book-board" style="--col: {{ $last + 1 }}"><x-guide-text :page="$last" :last="$last" /></div>
            @for($leaf = $last; $leaf >= 0; $leaf--)
                <div class="book-leaf {{ $leaf ? '' : 'is-cover' }}" style="--leaf: {{ $leaf }}; --count: {{ count($tabs) }}" :class="page >= {{ $leaf }} && 'is-turned'">
                    @if($leaf)
                        <div class="book-front" style="--col: {{ $leaf }}"><x-guide-text :page="$leaf - 1" :last="$last" /></div>
                    @else
                        <button type="button" class="book-front" @click="go(0)" aria-label="Buka bukunya">
                            <img src="{{ asset('images/mascot.png') }}" alt="" class="w-[190px]">
                            <span class="font-display text-[46px]/[1] text-cream">Panduan dapur</span>
                        </button>
                    @endif
                    <div class="book-back" style="--col: {{ $leaf + 1 }}" aria-hidden="true"><x-guide-picture :page="$leaf" /></div>
                </div>
            @endfor
        </div>
    </div>
</dialog>
