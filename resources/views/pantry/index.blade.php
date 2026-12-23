@extends('layouts.app')

@section('title', 'Stok Dapur - FoodCycle')
@section('shell', 'bleed')

@section('content')
{{-- The kitchen: a fridge and a cupboard that open, a pot on the hob for what will be cooked, and a shopping bag to add things.
     Phones show the fridge and the cupboard next to each other as two tabs, and the pot in a bar at the bottom. --}}
@php
    use App\Support\FoodArt;

    $items = $pantry->items;
    $shelves = $pantry->fridge();
    $dry = $pantry->cupboard();
    $soon = $pantry->soon();
    $double = $pantry->double();
    $undated = $items->whereNull('expires_at')->count();

    // The pot as it looks before the script takes over
    $arts = $items->map(fn ($item) => FoodArt::for($item->name))->unique();
    $shown = $soon->map(fn ($item) => FoodArt::for($item->name))->unique()->take(4);
    $names = $soon->unique('name_key')->pluck('name');

    $quick = ['Telur', 'Tahu', 'Tempe', 'Ayam', 'Sawi', 'Cabai'];
    $terms = collect(['Besok' => 1, '3 hari' => 3, '1 minggu' => 7, '1 bulan' => 30])->map(fn (int $days) => today()->addDays($days)->toDateString());
    $twin = session('twin');
    $plus = 'M12 5v14M5 12h14';
@endphp
<noscript><style>.fridge-doorway, .cupboard-shutter { display: none !important } @if($twin || $errors->any()) #tambah { display: block !important } @endif</style></noscript>

<div class="kitchen text-[17px]/[1.6]" @submit="stay($event)" :class="still && 'is-still'"
     x-data="pantryRacks(@js([
        'items' => $items->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'art' => FoodArt::for($item->name)])->values(),
        'picked' => $soon->pluck('id'),
        'name' => old('name') ?? '',
        'due' => old('expires_at') ?? '',
        'ask' => $twin || $errors->any(),
     ]))">

    <!-- What the buttons around the pot send -->
    <form method="POST" action="{{ route('assistant.fcai') }}" id="pantry-cook" @submit="cook($event)" hidden>
        @csrf
        <input type="hidden" name="ingredients" :value="ingredients" value="{{ $names->join(', ') }}">
        <input type="hidden" name="notes" value="Prioritaskan bahan dari stok dapur yang hampir kedaluwarsa agar tidak terbuang.">
    </form>
    <form method="POST" action="{{ route('pantry.destroy-many') }}" id="pantry-used" data-stay @submit="used($event)" hidden>
        @csrf @method('DELETE')
    </form>

    <div data-ground="light" class="scene">
        <div data-ground="dark" class="scene-sky" aria-hidden="true"></div>
        <div class="guest-wrap scene-grid">
            <div class="scene-wall" aria-hidden="true"></div>

            <div class="scene-head">
                <div class="mb-5 empty:hidden"><x-flash /></div>
                @if($errors->kitchen->any())<p class="mb-4 rounded-lg bg-[#ffe08a] px-4 py-2.5 text-base font-semibold text-ink" role="alert">{{ $errors->kitchen->first() }}</p>@endif
                <div class="scene-intro">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-3">
                            <h1 class="scene-title">Dapurmu</h1>
                            <button type="button" popovertarget="tambah" class="glass-pill glass-link h-[46px]! gap-1.5 pr-[18px]! pl-3! md:hidden"><x-glass-layers /><x-icon :d="$plus" :width="2.6" class="size-5!" />Tambah</button>
                        </div>
                        <p class="mt-2.5 max-w-[34em] text-base/[1.45] text-pretty text-[#e4eefc] md:text-[18px]/[1.5]">{{ $pantry->summary() }}@if($undated)<span class="max-md:hidden"> {{ $undated }} bahan belum punya tanggal.</span>@endif</p>
                        @if($double)
                            <form method="POST" action="{{ route('pantry.merge') }}" data-stay class="flex flex-wrap items-center gap-x-2.5 text-[#e4eefc] max-md:text-base">
                                @csrf @method('PATCH')
                                <input type="hidden" name="name" value="{{ $double['name'] }}">
                                <span>{{ \Illuminate\Support\Str::ucfirst($double['name']) }} tercatat {{ $double['times'] }} kali.</span>
                                <button type="submit" class="min-h-11 cursor-pointer font-bold text-white underline underline-offset-5">Gabungkan</button>
                            </form>
                        @endif
                    </div>
                    <!-- Wall calendar -->
                    <a href="{{ route('meal-plans.index') }}" class="calendar" aria-label="Buka menu mingguan, hari ini {{ now()->translatedFormat('l j F') }}" title="Menu mingguan">
                        <span class="calendar-month">{{ now()->translatedFormat('F') }}</span>
                        <span class="calendar-day">{{ now()->day }}</span>
                        <span class="calendar-note">Menu mingguan</span>
                    </a>
                </div>
            </div>

            <div class="scene-tabs glass-pill" role="group" aria-label="Pilih tempat">
                <x-glass-layers />
                @foreach(['Kulkas' => $items->count() - $dry->count(), 'Lemari' => $dry->count()] as $label => $count)
                    <button type="button" @click="slide({{ $loop->index }})" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" :aria-pressed="tab === {{ $loop->index }} ? 'true' : 'false'">{{ $label }}<span>{{ $count }}</span></button>
                @endforeach
            </div>

            <div class="scene-track" x-ref="track" @scroll.passive="look()">
                <div class="scene-fridge"><x-kitchen.fridge :shelves="$shelves" :soon="$soon" :picked="$soon" /></div>
                <div class="scene-cupboard"><x-kitchen.cupboard :items="$dry" :picked="$soon" :missing="$pantry->missingFromCupboard()" /></div>
            </div>

            <!-- The worktop -->
            <div class="scene-top">
                <div class="stove" @if($soon->isNotEmpty()) data-lit @endif :data-lit="picked.length > 0">
                    <svg class="stove-steam" viewBox="0 0 74 44" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" aria-hidden="true"><path d="M12 40c-9-10 8-16 0-30M37 36c-9-10 8-18 0-32M62 40c-9-10 8-16 0-30"/></svg>
                    <x-kitchen.pot :arts="$arts" :shown="$shown" />
                    <x-kitchen.hob />
                </div>
                <span class="scene-crock"><x-kitchen.crock /></span>
                <a href="{{ route('recipes.saved') }}" class="scene-book" aria-label="Buka resep tersimpan" title="Resep tersimpan"><x-kitchen.book /></a>
                <button type="button" popovertarget="tambah" class="scene-bag" aria-label="Tambah bahan" title="Tambah bahan">
                    <span><x-food.wortel /></span><span><x-food.sawi /></span>
                    <x-kitchen.bag class="relative" />
                    <b class="scene-bag-label">+ Tambah</b>
                </button>
            </div>
            <div class="scene-under">
                <div class="flex flex-wrap gap-2.5">
                    <button type="submit" form="pantry-cook" class="scene-cook" x-ref="cooker" :disabled="busy || !picked.length" @disabled($soon->isEmpty()) x-text="cookLabel">{{ $soon->isNotEmpty() ? 'Masak ' . $names->count() . ' bahan' : 'Masak' }}</button>
                    <button type="submit" form="pantry-used" class="scene-used" :disabled="busy || !picked.length">Sudah habis</button>
                </div>
                <p class="mt-2.5 min-h-[1.45em] leading-[1.45] break-words" aria-live="polite" x-text="says">{{ $soon->isNotEmpty() ? \Illuminate\Support\Str::ucfirst(\App\Support\PantryShelf::phrase($names, 5)) : 'Ketuk bahan untuk memasukkannya.' }}</p>
            </div>
        </div>
    </div>

    <!-- The pot, for when the button under the hob is out of sight; always so on phones -->
    <div class="tray" :data-on="picked.length > 0 && !cookerInView" x-cloak>
        <button type="button" popovertarget="panci" class="tray-pot" aria-label="Lihat isi panci">
            <x-kitchen.pot :arts="$arts" :shown="$shown" />
            <span class="tray-names" x-text="says"></span>
        </button>
        <button type="submit" form="pantry-cook" class="tray-cook" :disabled="busy" x-text="busy ? 'Tunggu' : `Masak ${names.length}`"></button>
    </div>
    <div popover id="panci" class="sheet" x-ref="pot" aria-label="Isi panci">
        <p class="sheet-title">Isi panci</p>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach($items as $item)
                <button type="button" class="pot-token" x-show="picked.includes({{ $item->id }})" @click="picked = picked.filter((id) => id !== {{ $item->id }})" aria-label="Keluarkan {{ $item->name }}">
                    <span class="w-[30px]"><x-dynamic-component :component="'food.' . FoodArt::for($item->name)" /></span>{{ \Illuminate\Support\Str::ucfirst($item->name) }}
                    <svg class="w-[11px]" viewBox="0 0 10 10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M1 1l8 8M9 1L1 9"/></svg>
                </button>
            @endforeach
        </div>
        <p class="cook-error" role="alert" x-show="problem" x-cloak x-text="problem"></p>
        <div class="mt-5 grid gap-2.5">
            <button type="submit" form="pantry-cook" class="scene-cook h-[54px]!" :disabled="busy" x-text="cookLabel"></button>
            <button type="submit" form="pantry-used" class="scene-used h-[54px]!" :disabled="busy">Sudah habis</button>
        </div>
    </div>

    <!-- Add something -->
    <div popover id="tambah" class="sheet is-add" x-ref="add" aria-label="Tambah bahan">
        <div class="flex items-center justify-between gap-3">
            <p class="sheet-title">Tambah bahan</p>
            <button type="button" popovertarget="tambah" popovertargetaction="hide" class="sheet-close" aria-label="Tutup"><x-icon d="M5 5l14 14M19 5L5 19" :width="2.4" class="size-5!" /></button>
        </div>
        <div class="pantry-quick" role="group" aria-label="Bahan yang sering dipakai">
            @foreach($quick as $word)
                <button type="button" @click="name = name === '{{ $word }}' ? '' : '{{ $word }}'" aria-pressed="false" :aria-pressed="name === '{{ $word }}' ? 'true' : 'false'">
                    <span><x-dynamic-component :component="'food.' . FoodArt::for($word)" /></span>{{ $word }}
                </button>
            @endforeach
        </div>

        <form method="POST" action="{{ route('pantry.store') }}" data-stay class="mt-4 grid gap-4">
            @csrf
            <div class="grid grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] gap-3">
                <div>
                    <label for="name" class="cook-label">Nama bahan</label>
                    <input id="name" name="name" required maxlength="100" autocomplete="off" x-model="name" value="{{ old('name') }}" placeholder="Misalnya bayam" class="cook-input" @error('name') aria-describedby="name-error" @enderror>
                </div>
                <div>
                    <label for="quantity" class="cook-label">Jumlah</label>
                    <input id="quantity" name="quantity" maxlength="50" autocomplete="off" value="{{ old('quantity') }}" placeholder="1 ikat" class="cook-input">
                </div>
                @error('name')<p class="cook-error col-span-2 mt-0!" id="name-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="expires_at" class="cook-label">Tahan sampai</label>
                <div class="mt-[7px] flex flex-wrap gap-1.5">
                    @foreach($terms as $label => $date)<button type="button" class="home-pill" @click="due = due === '{{ $date }}' ? '' : '{{ $date }}'" aria-pressed="false" :aria-pressed="due === '{{ $date }}' ? 'true' : 'false'">{{ $label }}</button>@endforeach
                    <input id="expires_at" name="expires_at" type="date" x-model="due" value="{{ old('expires_at') }}" class="cook-input mt-0! w-auto! flex-[1_1_150px]" @error('expires_at') aria-describedby="date-error" @enderror>
                </div>
                @error('expires_at')<p class="cook-error" id="date-error" role="alert">{{ $message }}</p>@enderror
            </div>

            @if($twin)
                <div class="pantry-twin" role="alert">
                    <p class="font-bold">{{ \Illuminate\Support\Str::ucfirst($twin['name']) }} sudah ada di dapur</p>
                    <p>Sekarang: {{ $twin['now'] }}.<br>Kalau digabung: {{ $twin['merged'] }}.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="submit" name="merge" value="1" class="pantry-save px-5!">Gabungkan</button>
                        <button type="submit" name="merge" value="0" class="home-pill">Taruh terpisah</button>
                    </div>
                </div>
            @else
                <button type="submit" class="pantry-save mt-1 h-[52px]!">Simpan ke dapur</button>
            @endif
        </form>
    </div>

    <x-cook-dialog>Mencari resep yang memakai bahan di panci.</x-cook-dialog>
    <x-kitchen-footer data-ground="theme" />
</div>
@endsection
