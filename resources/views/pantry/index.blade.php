@extends('layouts.app')

@section('title', 'Stok Dapur - FoodCycle')
@section('shell', 'bleed')

@section('content')
{{-- The open fridge: what has to be cooked first stands in the blue part, next to a glass panel with the pot.
     The other racks and the card to add ingredients are below it. --}}
@php
    use App\Support\FoodArt;

    $items = $pantry->items;
    $empty = $items->isEmpty();
    $racks = $pantry->racks();
    $picked = $pantry->pickedIds();
    $double = $pantry->double();

    // The pot as it looks before the script takes over
    $inPot = $items->whereIn('id', $picked);
    $potNames = $inPot->unique('name_key')->pluck('name');
    $potArts = $inPot->map(fn ($item) => FoodArt::for($item->name))->unique()->take(4);

    $quick = ['Telur', 'Tahu', 'Tempe', 'Ayam', 'Sawi', 'Cabai'];
    $terms = collect(['Besok' => 1, '3 hari' => 3, '1 minggu' => 7, '1 bulan' => 30])->map(fn (int $days) => today()->addDays($days)->toDateString());
    $twin = session('twin');
@endphp
<div class="kitchen text-[17px]/[1.6]" @submit="stay($event)"
     x-data="pantryRacks(@js([
        'items' => $items->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'art' => FoodArt::for($item->name)])->values(),
        'picked' => $picked,
        'name' => old('name') ?? '',
        'due' => old('expires_at') ?? '',
     ]))">
    <div data-ground="busy" class="guest-wrap pantry">
        <div data-ground="dark" @class(['pantry-wall', 'has-board' => $empty || !$racks->has('soon'), 'is-bare' => !$empty && !$racks->has('soon')]) aria-hidden="true"></div>

        <div @class(['pantry-head', 'pb-7' => $empty])>
            <div class="mb-5 empty:hidden"><x-flash /></div>
            <h1 class="home-title">Isi kulkasmu</h1>
            <p class="mt-3.5 max-w-[34em] text-[18px]/[1.55] text-pretty text-[#e4eefc]">{{ $pantry->summary() }}</p>
            @if($double)
                <form method="POST" action="{{ route('pantry.merge') }}" data-stay class="flex flex-wrap items-center gap-x-2.5 text-[#e4eefc]">
                    @csrf @method('PATCH')
                    <input type="hidden" name="name" value="{{ $double['name'] }}">
                    <span>{{ \Illuminate\Support\Str::ucfirst($double['name']) }} tercatat {{ $double['times'] }} kali.</span>
                    <button type="submit" class="min-h-11 cursor-pointer font-bold text-white underline underline-offset-5">Gabungkan</button>
                </form>
            @endif
            <a href="#tambah" class="glass-pill glass-link mt-3 nav:hidden"><x-glass-layers />Tambah bahan</a>
        </div>

        @if($racks->has('soon'))
            <div class="pantry-first"><x-pantry-rack :rack="$racks['soon']" :picked="$picked" /></div>
        @endif

        @if($racks->except('soon')->isNotEmpty())
            <div class="pantry-rest">
                @foreach($racks->except('soon') as $rack)<x-pantry-rack :rack="$rack" :picked="$picked" />@endforeach
            </div>
        @endif

        <div class="pantry-side">
            @unless($empty)
                <section data-ground="dark" class="pot glass-pill" :class="busy && 'is-busy'" aria-label="Bahan yang akan dimasak">
                    <x-glass-layers />
                    <div class="pot-top">
                        <div class="pot-art" aria-hidden="true">
                            <svg class="pot-steam" x-show="picked.length" @if(!$picked) style="display: none" @endif viewBox="0 0 74 44" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round"><path d="M12 40c-9-10 8-16 0-30M37 36c-9-10 8-18 0-32M62 40c-9-10 8-16 0-30"/></svg>
                            <div class="pot-foods">
                                @foreach($items->map(fn ($item) => FoodArt::for($item->name))->unique() as $art)
                                    <span x-show="foods.includes('{{ $art }}')" :style="{ order: foods.indexOf('{{ $art }}') }" @if(!$potArts->contains($art)) style="display: none" @endif><x-dynamic-component :component="$art === 'nasi' ? 'dish.nasi' : 'food.' . $art" /></span>
                                @endforeach
                            </div>
                            <x-dish.panci class="relative" />
                        </div>
                        <div class="min-w-0 pb-1.5">
                            <h2 class="mb-1 font-display text-[26px]/[1.1] text-cream" x-text="title">{{ $picked ? 'Masuk panci' : 'Pancinya kosong' }}</h2>
                            <p class="text-[17px]/[1.45] break-words" aria-live="polite" x-text="says">{{ $picked ? \Illuminate\Support\Str::ucfirst(\App\Support\PantryShelf::phrase($potNames, 5)) : 'Ketuk bahan di rak untuk memasukkannya.' }}</p>
                        </div>
                    </div>
                    <div class="mt-[18px] flex gap-2.5">
                        <form method="POST" action="{{ route('assistant.fcai') }}" class="flex-1" @submit="cook($event)">
                            @csrf
                            <input type="hidden" name="ingredients" :value="ingredients" value="{{ $potNames->join(', ') }}">
                            <input type="hidden" name="notes" value="Prioritaskan bahan dari stok dapur yang hampir kedaluwarsa agar tidak terbuang.">
                            <button type="submit" class="pot-cook" :disabled="busy || !picked.length" @disabled(!$picked) x-text="busy ? 'Tunggu sebentar' : names.length ? `Masak ${names.length} bahan` : 'Masak'">{{ $picked ? 'Masak ' . $potNames->count() . ' bahan' : 'Masak' }}</button>
                        </form>
                        <form method="POST" action="{{ route('pantry.destroy-many') }}" id="pantry-used" data-stay @submit="used($event)">
                            @csrf @method('DELETE')
                            <button type="submit" class="pot-used" :disabled="busy || !picked.length">Sudah habis</button>
                        </form>
                    </div>
                </section>
            @endunless

            <section data-ground="busy" class="pantry-add" id="tambah" x-ref="add">
                <h2 class="font-display text-[27px]/[1.1]">Tambah bahan</h2>
                <div class="pantry-quick" role="group" aria-label="Bahan yang sering dipakai">
                    @foreach($quick as $name)
                        <button type="button" @click="name = name === '{{ $name }}' ? '' : '{{ $name }}'" aria-pressed="false" :aria-pressed="name === '{{ $name }}' ? 'true' : 'false'">
                            <span><x-dynamic-component :component="'food.' . FoodArt::for($name)" /></span>{{ $name }}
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
                            <p class="font-bold">{{ \Illuminate\Support\Str::ucfirst($twin['name']) }} sudah ada di rak</p>
                            <p>Sekarang: {{ $twin['now'] }}.<br>Kalau digabung: {{ $twin['merged'] }}.</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <button type="submit" name="merge" value="1" class="pantry-save px-5!">Gabungkan</button>
                                <button type="submit" name="merge" value="0" class="home-pill">Taruh terpisah</button>
                            </div>
                        </div>
                    @else
                        <button type="submit" class="pantry-save mt-1">Taruh di rak</button>
                    @endif
                </form>
            </section>
        </div>
    </div>

    <x-kitchen-footer data-ground="theme" />
</div>
@endsection
