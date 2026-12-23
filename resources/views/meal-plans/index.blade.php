@extends('layouts.app')

@section('title', ($week ? $week->plan->title . ' - ' : '') . 'Menu Mingguan - FoodCycle')
@section('shell', 'bleed')

@section('content')
{{-- One week of dishes on two shelves. Without a menu the card beside them holds the form; with one it shows the chosen day,
     and the shopping list is on the receipt below. --}}
@php
    $rupiah = fn (int $amount) => 'Rp' . "\u{00A0}" . number_format($amount, 0, ',', '.');
    $plan = $week?->plan;
    $today = $week?->today();
    $open = $today ?? 0;
    $missing = array_filter($week?->shopping ?? [], fn (array $item) => !$item['bought'] && !$item['have']);
    $atHome = array_filter($week?->shopping ?? [], fn (array $item) => !$item['bought'] && $item['have']);
    $tick = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8.5 6.5 12 13 4.5"/></svg>';
@endphp
<div class="kitchen week text-[17px]/[1.6]"
     x-data="weekMenu(@js([
        'title' => $plan?->title,
        'day' => $open,
        'items' => $week?->shopping ?? [],
        'saveUrl' => $plan ? route('meal-plans.shop', $plan->id) : null,
        'budget' => (int) old('budget', 150000),
        'servings' => max(1, min(10, (int) old('servings', 2))),
        'ask' => $week && $errors->any(),
     ]))">

    <section data-ground="dark" class="bg-brand-700 pt-[84px] text-white">
        <div class="guest-wrap empty:hidden"><x-flash /></div>

        <div class="guest-wrap home-hero week-hero">
            <div class="home-left">
                <div>
                    <h1 class="home-title">{{ !$week ? 'Masak apa seminggu ini?' : ($today !== null ? 'Menu minggu ini' : 'Menu ' . $plan->created_at->translatedFormat('j F')) }}</h1>
                    <p class="mt-4 max-w-[31em] text-[18px]/[1.55] text-balance text-[#e4eefc]" x-show="!busy">{{ $week ? $week->summary() : 'Tentukan anggarannya, lalu tujuh hari terisi sekaligus. Bahannya saling dipakai lagi, jadi tidak ada yang terbuang.' }}</p>
                    <p class="mt-4 max-w-[31em] text-[18px]/[1.55] text-[#e4eefc]" x-show="busy" x-cloak>Menunya sedang disusun. Biasanya 10 sampai 20 detik.</p>
                    @if($week)
                        <button type="button" popovertarget="menu-baru" class="glass-pill glass-link mt-4" x-show="!busy"><x-glass-layers />Susun menu baru</button>
                    @endif
                </div>

                @if($week)
                    <div class="stock" role="group" aria-label="Pilih hari" x-show="!busy">
                        @foreach(array_chunk($week->days, 4, true) as $row)
                            <div class="stock-row">
                                @foreach($row as $i => $day)
                                    <button type="button" class="stock-item" title="{{ $day['menu'] }}" @click="choose({{ $i }})" aria-pressed="{{ $i === $open ? 'true' : 'false' }}" :aria-pressed="day === {{ $i }} ? 'true' : 'false'">
                                        <span class="stock-art">@if($day['dish']['foods'])<x-dish-art :dish="$day['dish']" />@else<span class="week-box"><x-food.wadah /></span>@endif</span>
                                        <span class="stock-lip" data-ground="theme">
                                            <span class="stock-tag"><span>{{ $day['day'] }}</span><span class="stock-note {{ $i === $today ? 'is-soon' : '' }}">{{ $i === $today ? 'hari ini' : ($day['cost'] ? $rupiah($day['cost']) : 'menu') }}</span></span>
                                        </span>
                                    </button>
                                @endforeach
                                @if($loop->last && count($row) < 4)
                                    <a href="#belanja" class="stock-item">
                                        <span class="stock-art"><span class="week-bag"><span><x-food.wortel /></span><span><x-food.sawi /></span><x-kitchen.bag class="relative" /></span></span>
                                        <span class="stock-lip" data-ground="theme"><span class="stock-tag"><span>Belanja</span><span class="stock-note">{{ count($week->shopping) }} bahan</span></span></span>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="stock" @if($week) x-show="busy" x-cloak @endif><x-week.shelves /></div>
            </div>

            <div class="week-side" x-ref="card">
                <section class="week-card" data-ground="theme" aria-label="{{ $week ? 'Menu per hari' : 'Susun menu seminggu' }}">
                    @if($week)
                        @foreach($week->days as $i => $day)
                            @php $have = count(array_filter($day['ingredients'], fn ($item) => $item['have'])); @endphp
                            <article class="week-day" x-show="day === {{ $i }} && !busy" @if($i !== $open) x-cloak @endif>
                                <div class="week-pic {{ $day['dish']['foods'] ? 'is-' . $day['dish']['vessel'] : '' }}" aria-hidden="true">
                                    @if($day['dish']['foods'])<x-dish-art :dish="$day['dish']" />@else<span class="week-box"><x-food.wadah /></span>@endif
                                </div>
                                <div class="week-text">
                                    <p class="text-base font-bold">{{ $day['day'] }}{{ $i === $today ? ', hari ini' : '' }}</p>
                                    <h2 class="mt-1 font-display text-[33px]/[1.06] text-balance break-words">{{ $day['menu'] }}</h2>
                                    @if($day['description'])<p class="mt-2.5 leading-[1.5]">{{ $day['description'] }}</p>@endif
                                    @if($day['ingredients'])
                                        <p class="mt-5 text-base font-semibold">{{ $have === count($day['ingredients']) ? 'Semua bahan utamanya ada di dapur' : ($have ? 'Punya ' . $have . ' dari ' . count($day['ingredients']) . ' bahan utama' : 'Bahan utama') }}</p>
                                        <ul class="week-foods">
                                            @foreach($day['ingredients'] as $item)
                                                <li @class(['is-missing' => $have && !$item['have']])><span><x-dynamic-component :component="'food.' . $item['art']" /></span>{{ $item['name'] }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    <form method="POST" action="{{ route('assistant.fcai') }}" class="week-go" @submit="cooking = true">
                                        @csrf
                                        <input type="hidden" name="ingredients" value="{{ \Illuminate\Support\Str::limit(implode(', ', array_column($day['ingredients'], 'name')) ?: $day['menu'], 490, '') }}">
                                        <input type="hidden" name="notes" value="{{ \Illuminate\Support\Str::limit('Buat resep lengkap untuk menu: ' . $day['menu'], 290) }}">
                                        <input type="hidden" name="servings" value="{{ $plan->servings }}">
                                        <button type="submit" class="btn-sun h-14 px-7!" :disabled="cooking" x-text="cooking ? 'Sedang diracik' : 'Buat resepnya'">Buat resepnya</button>
                                        @if($day['cost'])<span class="text-base text-[var(--soft)]">sekitar <b class="text-[var(--text)]">{{ $rupiah($day['cost']) }}</b></span>@endif
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    @else
                        <x-week.form :stock="$stock" class="week-text" x-show="!busy" />
                    @endif

                    <div class="cook-busy week-text" x-show="busy" x-cloak role="status">
                        <div class="cook-pot"><x-dish.panci /></div>
                        <p class="mt-5 font-display text-[30px]/[1.1]">Sedang disusun</p>
                        <p class="mt-1.5 text-base text-[var(--soft)]" x-text="waiting"></p>
                    </div>
                </section>
            </div>
        </div>
    </section>
    <div data-ground="theme" class="h-[18px] bg-[var(--lip)]"></div>

    @if($week)
        <div data-ground="theme" class="guest-wrap week-below" id="belanja">
            <!-- Shopping list -->
            <form method="POST" action="{{ route('meal-plans.stock', $plan->id) }}" class="receipt week-receipt" data-ground="light" x-ref="shopping" aria-labelledby="shopping-title">
                @csrf
                <h2 id="shopping-title" class="font-display text-[34px]/[1.05]">Belanja seminggu</h2>
                <p class="mt-[5px] text-[15px]/[1.45] text-ink-soft">Centang yang sudah masuk keranjang. Centangnya tersimpan, jadi bisa dibuka lagi di pasar.</p>
                <ul class="week-list">
                    @foreach($week->shopping as $i => $item)
                        <li>
                            <label class="recipe-item week-item {{ $item['stored'] ? 'is-stored' : '' }}">
                                <input type="checkbox" name="bought[]" value="{{ $i }}" autocomplete="off" x-model="items[{{ $i }}].bought" @checked($item['bought']) @disabled($item['stored']) @change="save()">
                                <span class="recipe-box">{!! $tick !!}</span>
                                <span class="week-art" aria-hidden="true"><x-dynamic-component :component="'food.' . $item['art']" /></span>
                                <span class="min-w-0">
                                    <span class="recipe-item-name font-semibold break-words">{{ $item['name'] }}</span>
                                    <span class="block text-sm text-ink-soft">{{ $item['amount'] }}@if($item['amount'] && ($item['stored'] || $item['have'])), @endif @if($item['stored'])<span class="whitespace-nowrap">sudah di dapur</span>@elseif($item['have'])<span class="font-semibold whitespace-nowrap text-[#1d6f35]">ada di dapur</span>@endif</span>
                                </span>
                                @if($item['price'])<span class="recipe-item-price">{{ $rupiah($item['price']) }}</span>@endif
                            </label>
                        </li>
                    @endforeach
                </ul>
                <div class="recipe-sum">
                    <div><span>Total belanja</span><span>{{ $rupiah($plan->estimated_cost) }}</span></div>
                    <div><span>Sudah di keranjang</span><span x-text="'Rp\u00a0' + rupiah(inBasket)">{{ $rupiah(array_sum(array_column(array_filter($week->shopping, fn ($item) => $item['bought']), 'price'))) }}</span></div>
                    @if($atHome)<div><span>Masih ada di dapur</span><span x-text="'Rp\u00a0' + rupiah(atHome)">{{ $rupiah(array_sum(array_column($atHome, 'price'))) }}</span></div>@endif
                    <div class="mt-[5px]" aria-live="polite">
                        <span class="font-bold" x-text="missing.length ? `Tinggal ${missing.length} bahan` : 'Semua sudah dibeli'">{{ $missing ? 'Tinggal ' . count($missing) . ' bahan' : 'Semua sudah dibeli' }}</span>
                        <span class="font-display text-[32px]/[1.1] whitespace-nowrap" x-text="'Rp\u00a0' + rupiah(toBuy)">{{ $rupiah(array_sum(array_column($missing, 'price'))) }}</span>
                    </div>
                </div>
                <div class="mt-5 flex flex-wrap gap-2">
                    <button type="submit" class="btn-sun h-[50px] flex-[1_1_240px] rounded-lg! px-5! text-[17px]!" x-show="fresh.length" x-text="`Masukkan ${fresh.length} bahan ke dapur`" @if(!array_filter($week->shopping, fn ($item) => $item['bought'] && !$item['stored'])) style="display: none" @endif>Masukkan ke dapur</button>
                    <a class="recipe-button flex-[1_1_180px]" href="https://wa.me/" :href="'https://wa.me/?text=' + encodeURIComponent(list)" target="_blank" rel="noopener" x-show="missing.length">Kirim ke WhatsApp</a>
                    <button type="button" class="recipe-button is-quiet flex-[1_1_110px]" @click="copy()" x-show="missing.length" x-text="copied ? 'Tersalin' : 'Salin'">Salin</button>
                </div>
                <p class="cook-error" role="alert" x-show="notice" x-cloak x-text="notice"></p>
            </form>

            <aside class="week-aside">
                @if($plan->tips)
                    <div class="week-tip">
                        <h2 class="font-display text-[25px]/[1.1]">Tips hemat</h2>
                        <p class="mt-2">{{ $plan->tips }}</p>
                    </div>
                @endif
                @if($others->isNotEmpty())
                    <section>
                        <h2 class="font-display text-[27px]/[1.1]">Menu lainnya</h2>
                        <ul class="mt-3.5 grid gap-3">
                            @foreach($others as $other)
                                <li><a href="{{ route('meal-plans.show', $other->id) }}" class="week-other">
                                    <span class="week-trio" aria-hidden="true">@foreach(array_slice($other->days, 0, 3) as $day)<x-dish-art :dish="\App\Support\FoodArt::dish($day['menu'], \App\Support\FoodArt::items($day['main_ingredients'] ?? []))" />@endforeach</span>
                                    <span class="min-w-0">
                                        <span class="block font-bold break-words">{{ $other->title }}</span>
                                        <span class="block text-[15px] text-[var(--soft)]">{{ $other->created_at->translatedFormat($other->created_at->isCurrentYear() ? 'j F' : 'j F Y') }}, {{ $rupiah($other->estimated_cost) }}</span>
                                    </span>
                                </a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif
                <form method="POST" action="{{ route('meal-plans.destroy', $plan->id) }}" onsubmit="return confirm('Hapus menu ini? Daftar belanjanya ikut terhapus.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="kitchen-link min-h-11 text-[var(--alert)]!">Hapus menu ini</button>
                </form>
            </aside>
        </div>

        <div popover id="menu-baru" class="sheet is-add" x-ref="sheet" aria-label="Susun menu baru">
            <div class="mb-4 flex items-center justify-between gap-3">
                <p class="sheet-title">Susun menu baru</p>
                <button type="button" popovertarget="menu-baru" popovertargetaction="hide" class="sheet-close" aria-label="Tutup"><x-icon d="M5 5l14 14M19 5L5 19" :width="2.4" class="size-5!" /></button>
            </div>
            <x-week.form :stock="$stock" />
        </div>
    @endif

    <x-kitchen-footer data-ground="theme" />
</div>
@endsection
