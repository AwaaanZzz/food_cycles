@extends('layouts.app')

@section('title', 'Resep Komunitas - FoodCycle')
@section('shell', 'bleed')

@section('content')
@php
    $types = [null => 'Semua', 'fcai' => 'Dari bahan', 'fcbb' => 'Dari anggaran', 'fbpb' => 'Dari foto'];
    $url = fn (string $feed, ?string $type) => route('community.index', array_filter(['feed' => $feed === 'for_you' ? null : $feed, 'type' => $type]));
    $hasStock = $shelf->stock->isNotEmpty();
    $order = match (true) {
        $feed === 'latest' => 'Yang paling baru dibuat ada di atas.',
        $feed === 'popular' => 'Yang paling sering disimpan ada di atas.',
        $hasStock => 'Yang paling cocok dengan isi dapurmu ada di atas.',
        default => 'Catat stok dapurmu, supaya resep yang bahannya sudah kamu punya naik ke atas.',
    };
@endphp
<div class="kitchen text-[17px]/[1.6]">
    <section data-ground="dark" class="bg-brand-700 pt-[84px] text-white">
        <div class="guest-wrap empty:hidden"><x-flash /></div>
        <div class="guest-wrap feed-hero">
            <div class="feed-intro">
                <h1 class="home-title">Resep dari komunitas</h1>
                <p class="mt-4 max-w-[30em] text-[18px]/[1.55] text-[#e4eefc]">{{ $order }}</p>
                @if(!$hasStock)
                    <a href="{{ route('pantry.index') }}" class="mt-1 inline-flex min-h-11 items-center font-bold underline underline-offset-5">Catat stok dapur</a>
                @endif
            </div>
            @if($hasStock)
                <!-- The stock that decides the order -->
                <div class="feed-stock" aria-hidden="true">
                    @foreach($shelf->stock->map(fn ($item) => \App\Support\FoodArt::for($item->name))->unique()->take(4) as $art)<span><x-dynamic-component :component="'food.' . $art" /></span>@endforeach
                </div>
            @endif
        </div>
    </section>
    <div data-ground="theme" class="feed-board"></div>

    <div data-ground="theme" class="guest-wrap pt-9 pb-[88px]">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-x-8 gap-y-3">
            <nav class="flex flex-wrap gap-2" aria-label="Urutan resep">
                @foreach(\App\Services\CommunityRecommender::FEEDS as $key => $label)
                    <a href="{{ $url($key, $type) }}" class="home-pill" @if($feed === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <nav class="feed-types" aria-label="Cara resep dibuat">
                @foreach($types as $key => $label)
                    <a href="{{ $url($feed, $key ?: null) }}" @if((string) $type === (string) $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <h2 class="sr-only">{{ \App\Services\CommunityRecommender::FEEDS[$feed] }}</h2>
        <div class="post-feed is-wide">
            @forelse($recipes as $recipe)
                <x-community-post :recipe="$recipe" :feed="$feed" :lead="$loop->first" />
            @empty
                <div class="post-empty">
                    @if($type)
                        <h3 class="font-display text-2xl">Belum ada resep {{ \Illuminate\Support\Str::lower($types[$type]) }}</h3>
                        <a href="{{ $url($feed, null) }}" class="kitchen-link mt-1.5 inline-block text-base!">Lihat semua resep</a>
                    @else
                        <h3 class="font-display text-2xl">Belum ada resep dari pengguna lain</h3>
                        <p class="mt-1.5 text-base text-[var(--soft)]">Begitu ada yang membuat resep, resepnya muncul di sini. Resepmu sendiri ada di Riwayat.</p>
                    @endif
                </div>
            @endforelse
        </div>
        <div class="mt-9 empty:hidden">{{ $recipes->links('pagination.kitchen') }}</div>
    </div>

    <x-kitchen-footer data-ground="theme" />
</div>
@endsection
