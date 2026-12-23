@extends('layouts.app')

@php
    $filters = [null => 'Semua', 'fcai' => 'Bahan & Peralatan', 'fcbb' => 'Sesuai Anggaran', 'fbpb' => 'Dari Foto'];
@endphp

@section('title', 'Resep Komunitas - FoodCycle')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

    <x-page-header
        eyebrow="Rekomendasi untuk Anda"
        title="Resep Komunitas"
        subtitle="Resep yang dibuat pengguna lain, diurutkan dari yang paling cocok dengan stok dapur, kebiasaan, dan yang paling sering disimpan."
        icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
        <x-slot:actions>
            <a href="{{ route('recipes.saved') }}" class="btn btn-secondary">Koleksi tersimpan</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <nav class="flex gap-2 overflow-x-auto pb-1" aria-label="Pilih feed resep">
            @foreach(\App\Services\CommunityRecommender::FEEDS as $key => $label)
                @php $active = $feed === $key; @endphp
                <a href="{{ route('community.index', array_filter(['feed' => $key === 'for_you' ? null : $key, 'type' => $type])) }}" @if($active) aria-current="page" @endif
                   class="whitespace-nowrap rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $active ? 'border-slate-900 bg-slate-900 text-white dark:border-white dark:bg-white dark:text-slate-900' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:text-white' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
        <nav class="inline-flex w-full overflow-x-auto rounded-xl bg-slate-100 p-1 dark:bg-slate-800/70 md:w-auto" aria-label="Filter jenis resep">
            @foreach($filters as $key => $label)
                @php $active = ($type ?? '') === (string) $key; @endphp
                <a href="{{ route('community.index', array_filter(['feed' => $feed === 'for_you' ? null : $feed, 'type' => $key])) }}" @if($active) aria-current="page" @endif
                   class="whitespace-nowrap rounded-lg px-3.5 py-1.5 text-xs font-semibold transition {{ $active ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </div>

    @if($recipes->count() > 0)
        {{-- Photo recipes as cards, the rest of this page as compact posts --}}
        @php [$photoRecipes, $textRecipes] = collect($recipes->items())->partition(fn ($r) => filled($r->image_path)); @endphp
        @if($photoRecipes->isNotEmpty())
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($photoRecipes as $recipe)
                    <x-community-card :recipe="$recipe" />
                @endforeach
            </div>
        @endif
        @if($textRecipes->isNotEmpty())
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 {{ $photoRecipes->isNotEmpty() ? 'mt-5' : '' }}">
                @foreach($textRecipes as $recipe)
                    <x-community-tweet :recipe="$recipe" />
                @endforeach
            </div>
        @endif
        <div class="mt-8">{{ $recipes->links() }}</div>
    @else
        <x-empty-state title="Belum ada resep dari komunitas" text="Saat pengguna lain membuat resep, rekomendasinya akan muncul di sini." />
    @endif
</div>
@endsection
