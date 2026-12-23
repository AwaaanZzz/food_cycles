@extends('layouts.app')

@section('title', ($saved ? 'Resep Tersimpan' : 'Riwayat Resep') . ' - FoodCycle')
@section('shell', 'bleed')

@section('content')
{{-- Riwayat (everything) and Tersimpan ($saved): a blue top with a glass search bar, then the recipes on their shelves --}}
@php
    $route = $saved ? 'recipes.saved' : 'recipes.index';
    $url = fn (array $filter = []) => route($route, array_filter(['q' => $search ?: null] + $filter));
    $filters = ['Semua' => [], 'Dari bahan' => ['type' => 'fcai'], 'Dari anggaran' => ['type' => 'fcbb'], 'Dari foto' => ['type' => 'fbpb']]
        + ($saved ? ['Bahan lengkap' => ['ready' => 1]] : []);
    $active = array_filter(['type' => $type, 'ready' => $ready ? 1 : null]);

    // Tersimpan is one long shelf; Riwayat starts a new one per period
    $shelves = $recipes->getCollection()->groupBy(fn ($recipe) => $saved ? '' : \App\Support\CookingHistory::period($recipe->created_at));
    $blank = $recipes->total() === 0 && $search === '' && !$active; // nothing cooked or saved at all
    $showpiece = $saved ? $recipes->getCollection()->map(fn ($recipe) => \App\Support\FoodArt::dish($recipe->title, $recipe->receipt->items))->sortByDesc(fn ($dish) => count($dish['foods']))->first(fn ($dish) => $dish['foods']) : null;
@endphp
<div class="kitchen text-[17px]/[1.6]" x-data="recipeShelf()" :class="lens && 'has-lens'">
    <x-glass-map id="glass-lens-search" :src="asset('images/glass-pill.png')" width="400" height="52" data-fits="recipe-search" />
    <x-glass-map id="glass-lens-filters" :src="asset('images/glass-pill.png')" width="432" height="52" data-fits="recipe-filters" />
    <x-glass-map id="glass-lens-round" :src="asset('images/glass-round.png')" width="44" height="44" />

    <section data-ground="dark" class="bg-brand-700 pt-[84px] text-white">
        <div class="guest-wrap empty:hidden"><x-flash /></div>
        <div class="guest-wrap history-hero">
            <div class="history-lead">
                <h1 class="home-title">{{ $saved ? 'Resep simpananmu' : 'Riwayat masakmu' }}</h1>
                <p class="mt-3.5 max-w-[44em] text-[18px]/[1.55] text-balance text-[#e4eefc]">{{ $summary }}</p>

                <div class="history-tools">
                    <form method="GET" action="{{ route($route) }}" role="search" id="recipe-search" class="history-search glass-pill" @submit.prevent="search($refs.words.value)">
                        <x-glass-layers lens="glass-lens-search" />
                        @foreach($active as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
                        <x-icon d="M20 20l-4.5-4.5M17.5 10.5a7 7 0 1 1-14 0 7 7 0 0 1 14 0z" :width="2.2" />
                        <input type="search" name="q" x-ref="words" value="{{ $search }}" maxlength="100" placeholder="Cari judul atau bahan" aria-label="Cari resep" autocomplete="off" @input.debounce.350ms="search($el.value)">
                    </form>
                    <nav id="recipe-filters" class="history-filters glass-pill" aria-label="Pilih resep" @click="if ($event.target.closest('a') && !$event.ctrlKey && !$event.metaKey && !$event.shiftKey) { $event.preventDefault(); filter($event.target.closest('a')) }">
                        <x-glass-layers lens="glass-lens-filters" />
                        <div class="glass-segments">
                            @foreach($filters as $label => $filter)<a href="{{ $url($filter) }}" @if($filter == $active) aria-current="page" @endif>{{ $label }}</a>@endforeach
                        </div>
                    </nav>
                </div>
                <p class="sr-only" role="status" x-text="found"></p>
            </div>

            <!-- On the shelf: what the user cooks with most, or one of the saved dishes -->
            @if($favourites->isNotEmpty())
                <div class="history-stand" aria-hidden="true">
                    @foreach($favourites as $name)<span><x-dynamic-component :component="'food.' . \App\Support\FoodArt::for($name)" /></span>@endforeach
                </div>
            @elseif($showpiece)
                <div class="history-stand" aria-hidden="true"><x-dish-art :dish="$showpiece" /></div>
            @endif
        </div>
    </section>
    <div data-ground="theme" class="feed-board"></div>

    <div data-ground="busy" class="guest-wrap history-list">
        @if(!$saved && !$blank)<a href="{{ route('dashboard') }}#ai-workspace" class="btn-sun history-new">Buat resep baru</a>@endif

        <div id="recipe-list" class="transition-opacity" :class="busy && 'opacity-60'" data-found="{{ $recipes->total() ? $recipes->total() . ' resep' : 'Tidak ada resep' }}">
            @forelse($shelves as $period => $dishes)
                <section class="{{ $loop->first ? 'pt-7 md:pt-10' : 'pt-11' }}">
                    @if($period !== '')
                        <h2 class="mb-3.5 font-display text-[30px]/[1.1]">{{ $period }}</h2>
                    @else
                        <h2 class="sr-only">Resep tersimpan</h2>
                    @endif
                    <div class="dish-shelf">
                        @foreach($dishes as $recipe)<x-dish-card :recipe="$recipe" />@endforeach
                    </div>
                </section>
            @empty
                <div class="history-empty">
                    <img src="{{ asset('images/mascot.png') }}" alt="">
                    <div class="pb-[26px]">
                        <h2 class="font-display text-[32px]/[1.1]">Raknya kosong</h2>
                        @if($search !== '' || $active)
                            <p class="mt-1.5 text-[var(--soft)]">{{ $search !== '' ? 'Tidak ada resep yang cocok dengan “' . $search . '”.' : 'Belum ada resep dari pilihan ini.' }}</p>
                            <a href="{{ route($route) }}" class="home-pill mt-3.5">Tampilkan semua</a>
                        @elseif($saved)
                            <p class="mt-1.5 text-[var(--soft)]">Belum ada resep yang kamu simpan.</p>
                            <a href="{{ route('recipes.index') }}" class="home-pill mt-3.5">Pilih dari riwayat</a>
                        @else
                            <p class="mt-1.5 text-[var(--soft)]">Mulai dari bahan, anggaran, atau foto.</p>
                            <a href="{{ route('dashboard') }}#ai-workspace" class="btn-sun mt-3.5">Buat resep baru</a>
                        @endif
                    </div>
                </div>
            @endforelse
            <div class="mt-[52px] empty:hidden">{{ $recipes->links('pagination.kitchen') }}</div>
        </div>
    </div>

    <x-kitchen-footer data-ground="theme" />
</div>
@endsection
