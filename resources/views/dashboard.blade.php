@extends('layouts.app')

@section('title', 'Beranda - FoodCycle')
@section('shell', 'bleed')

@section('content')
@php
    $firstName = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before(trim($user->name), ' '), 18);
    $hour = now()->hour;
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));

    // After a failed request the same form opens again with what was filled in
    $modes = ['FCAI' => 'Dari bahan', 'FCBB' => 'Dari anggaran', 'FBPB' => 'Dari foto'];
    $mode = array_key_exists((string) old('mode'), $modes) ? old('mode') : 'FCAI';
    $old = fn (string $form, string $field, $default = null) => $mode === $form ? old($field, $default) : $default;

    $tools = ['Kompor Gas/Listrik' => 'Kompor', 'Wajan / Kuali' => 'Wajan', 'Teflon Anti Lengket' => 'Teflon', 'Panci Rebus' => 'Panci', 'Rice Cooker' => 'Rice cooker', 'Air Fryer' => 'Air fryer'];
    $myTools = (array) $old('FCAI', 'tools', $user->available_tools ?? ['Kompor Gas/Listrik', 'Wajan / Kuali']);
    $levels = ['Sangat Mudah & Cepat' => 'Mudah dan cepat', 'Sedang' => 'Sedang', 'Kreatif' => 'Kreatif'];
    $meals = ['Sarapan' => 'Pagi', 'Makan Siang' => 'Siang', 'Makan Malam' => 'Malam', 'Menu Harian' => 'Seharian'];

    $feedLabels = array_replace(\App\Services\CommunityRecommender::FEEDS, ['for_you' => 'Untuk kamu']);
    $note = '<span class="font-normal text-[var(--soft)]">(boleh kosong)</span>';
    $dashed = 'border-t-2 border-dashed border-[#9db1cc]';
@endphp
<x-community.script />
<div class="kitchen text-[17px]/[1.6]"
     x-data="recipeForms(@js([
        'stock' => $shelf->suggestions(),
        'soon' => $shelf->soonNames(),
        'mode' => $mode,
        'picked' => array_values(array_filter(array_map('trim', explode(',', (string) old('ingredients'))))),
        'budget' => (int) $old('FCBB', 'budget', 25000),
        'servings' => max(1, min(10, (int) old('servings', 2))),
     ]))">

    <!-- The open fridge: what to cook first, the stock, and the recipe forms -->
    <section data-ground="dark" class="bg-brand-700 pt-[84px] text-white">
        <div class="guest-wrap empty:hidden"><x-flash /></div>

        <div class="guest-wrap home-hero">
            <div class="home-left">
                <div>
                    <h1 class="home-title">Mau masak apa hari ini, {{ $firstName }}?</h1>
                    <p class="mt-4 max-w-[31em] text-[18px]/[1.55] text-[#e4eefc]">{{ $greeting }}. {{ $shelf->summary() }}</p>
                    <div class="mt-3.5 empty:hidden">
                        @if($shelf->stock->isEmpty())
                            <a href="{{ route('pantry.index') }}" class="inline-flex min-h-11 items-center font-bold underline underline-offset-5">Catat stok dapur</a>
                        @elseif($shelf->soonNames())
                            <button type="button" class="home-soon" @click="useSoon()">Pakai yang hampir kedaluwarsa</button>
                        @endif
                    </div>
                </div>

                <div class="stock" role="group" aria-label="Ketuk bahan untuk memakainya">
                    @foreach($shelf->items()->chunk(4) as $row)
                        <div class="stock-row">
                            @foreach($row as $item)
                                <button type="button" class="stock-item" title="{{ $item['name'] }}" @click="toggle(@js($item['name']))"
                                        aria-pressed="false" :aria-pressed="has(@js($item['name'])) ? 'true' : 'false'">
                                    <span class="stock-art"><x-dynamic-component :component="'food.' . $item['art']" /></span>
                                    <span class="stock-lip" data-ground="theme">
                                        <span class="stock-tag">
                                            <span>{{ $item['name'] }}</span>
                                            @if($item['note'])<span class="stock-note {{ $item['soon'] ? 'is-soon' : '' }}">{{ $item['note'] }}</span>@endif
                                        </span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                    @if($shelf->stock->isNotEmpty())
                        <a href="{{ route('pantry.index') }}" class="stock-more" data-ground="theme">{{ $shelf->hiddenCount() ? 'Lihat ' . $shelf->hiddenCount() . ' bahan lain' : 'Kelola stok dapur' }}</a>
                    @endif
                </div>
            </div>

            <div class="cook" id="ai-workspace">
                <img src="{{ asset('images/mascot.png') }}" alt="" class="cook-mascot">
                <section class="cook-card" x-ref="card" data-ground="theme" aria-label="Buat resep baru">
                    <div class="cook-tabs" role="tablist" aria-label="Cara membuat resep">
                        @foreach($modes as $key => $label)
                            <button type="button" role="tab" id="tab-{{ $key }}" class="cook-tab" aria-controls="form-{{ $key }}" :disabled="busy" @click="mode = '{{ $key }}'; problem = ''"
                                    aria-selected="{{ $key === $mode ? 'true' : 'false' }}" :aria-selected="mode === '{{ $key }}' ? 'true' : 'false'">{{ $label }}</button>
                        @endforeach
                    </div>

                    <!-- From ingredients -->
                    <form method="POST" action="{{ route('assistant.fcai') }}" class="cook-form" id="form-FCAI" role="tabpanel" aria-labelledby="tab-FCAI" novalidate
                          x-show="mode === 'FCAI' && !busy" @if($mode !== 'FCAI') x-cloak @endif @submit="submit($event)">
                        @csrf
                        <input type="hidden" name="mode" value="FCAI">
                        <input type="hidden" name="ingredients" x-ref="ingredients" :value="picked.join(', ')" value="{{ old('ingredients') }}">

                        <div>
                            <label class="cook-label" for="word">Bahan</label>
                            <div class="relative mt-[7px]" @click.outside="open = false">
                                <div class="cook-basket" @click.self="$refs.word.focus()">
                                    <template x-for="name in picked" :key="name.toLowerCase()">
                                        <button type="button" class="cook-token" @click="remove(name)" :aria-label="'Hapus ' + name">
                                            <span class="truncate" x-text="name"></span>
                                            <svg viewBox="0 0 10 10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M1 1l8 8M9 1L1 9"/></svg>
                                        </button>
                                    </template>
                                    <input type="text" id="word" x-ref="word" x-model="word" autocomplete="off" maxlength="100"
                                           role="combobox" aria-autocomplete="list" aria-controls="hits" aria-expanded="false" :aria-expanded="open && hits.length ? 'true' : 'false'"
                                           :aria-activedescendant="open && hits.length ? 'hit-' + active : null" aria-describedby="word-error"
                                           :placeholder="picked.length ? 'Ketik bahan lain' : 'Ketuk bahan di rak, atau ketik di sini'" placeholder="Ketik bahan"
                                           @input="typed()" @focus="open = true" @blur="open = false"
                                           @keydown.enter.prevent="choose()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.escape="open = false"
                                           @keydown.backspace="if (!word && picked.length) remove(picked.at(-1))">
                                </div>
                                <div class="cook-hits" id="hits" role="listbox" aria-label="Bahan dari stokmu" x-show="open && hits.length" x-cloak @mousedown.prevent>
                                    <template x-for="(hit, i) in hits" :key="hit.label">
                                        <button type="button" role="option" tabindex="-1" class="cook-hit" :id="'hit-' + i" :aria-selected="i === active ? 'true' : 'false'" @click="add(hit.name)">
                                            <span class="truncate" x-text="hit.label"></span>
                                            <span class="cook-hit-note" :class="hit.soon && 'is-soon'" x-text="hit.note"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <p class="cook-error" id="word-error" role="alert" x-show="problem" x-cloak x-text="problem"></p>
                            @error('ingredients')<p class="cook-error" x-show="!problem">{{ $message }}</p>@enderror
                        </div>

                        <fieldset class="min-w-0">
                            <div class="flex items-baseline justify-between">
                                <legend class="cook-label float-left">Alat masak</legend>
                                <button type="button" class="kitchen-link" @click="$refs.tools.querySelectorAll('input').forEach((box) => box.checked = true)">Pilih semua</button>
                            </div>
                            <div class="cook-options is-three" x-ref="tools">
                                @foreach($tools as $value => $label)
                                    <x-tick-option name="tools[]" :value="$value" :checked="in_array($value, $myTools)">{{ $label }}</x-tick-option>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="flex flex-wrap gap-x-[22px] gap-y-4">
                            <x-servings-stepper />
                            <div class="flex-[1_1_200px]">
                                <label class="cook-label" for="difficulty">Tingkat</label>
                                <select class="cook-input" id="difficulty" name="difficulty">
                                    @foreach($levels as $value => $label)
                                        <option value="{{ $value }}" @selected($old('FCAI', 'difficulty') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="cook-label" for="notes-FCAI">Catatan {!! $note !!}</label>
                            <input type="text" class="cook-input" id="notes-FCAI" name="notes" maxlength="300" value="{{ $old('FCAI', 'notes') }}" placeholder="Misalnya tanpa santan, rasa pedas manis">
                        </div>
                        <button type="submit" class="btn-sun cook-submit" x-text="picked.length ? `Buat resep dari ${picked.length} bahan` : 'Buat resep'">Buat resep</button>
                    </form>

                    <!-- From a budget -->
                    <form method="POST" action="{{ route('assistant.fcbb') }}" class="cook-form" id="form-FCBB" role="tabpanel" aria-labelledby="tab-FCBB" novalidate
                          x-show="mode === 'FCBB' && !busy" @if($mode !== 'FCBB') x-cloak @endif @submit="submit($event)">
                        @csrf
                        <input type="hidden" name="mode" value="FCBB">
                        <input type="hidden" name="budget" :value="budget">

                        <div>
                            <label class="cook-label" for="budget">Batas belanja</label>
                            <div class="mt-1 flex items-baseline gap-2.5 border-b-2 border-dashed border-[var(--dash)]">
                                <span class="font-display text-[34px]">Rp</span>
                                <input type="text" id="budget" x-ref="budget" inputmode="numeric" autocomplete="off" aria-describedby="budget-error"
                                       class="h-[76px] w-full min-w-0 bg-transparent font-display text-[58px] outline-none!" :value="budgetText" @input="budgetText = $el.value; $el.value = budgetText">
                            </div>
                            <p class="cook-error" id="budget-error" role="alert" x-show="problem" x-cloak x-text="problem"></p>
                            @error('budget')<p class="cook-error" x-show="!problem">{{ $message }}</p>@enderror
                            <div class="mt-3.5 flex flex-wrap gap-2">
                                @foreach([15000, 25000, 50000, 100000] as $amount)
                                    <button type="button" class="home-pill" @click="budget = {{ $amount }}; problem = ''" :aria-pressed="budget === {{ $amount }} ? 'true' : 'false'">{{ number_format($amount, 0, ',', '.') }}</button>
                                @endforeach
                            </div>
                        </div>

                        <fieldset class="min-w-0">
                            <legend class="cook-label">Untuk makan</legend>
                            <div class="cook-options">
                                @foreach($meals as $value => $label)
                                    <x-tick-option type="radio" name="meal_type" :value="$value" :checked="$old('FCBB', 'meal_type', 'Makan Siang') === $value">{{ $label }}</x-tick-option>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="flex flex-wrap gap-x-[22px] gap-y-4">
                            <x-servings-stepper />
                            <div class="flex-[1_1_200px]">
                                <label class="cook-label" for="notes-FCBB">Catatan {!! $note !!}</label>
                                <input type="text" class="cook-input" id="notes-FCBB" name="notes" maxlength="300" value="{{ $old('FCBB', 'notes') }}" placeholder="Misalnya tinggi protein">
                            </div>
                        </div>
                        <button type="submit" class="btn-sun cook-submit">Susun menu hemat</button>
                    </form>

                    <!-- From a photo -->
                    <form method="POST" action="{{ route('assistant.fbpb') }}" enctype="multipart/form-data" class="cook-form" id="form-FBPB" role="tabpanel" aria-labelledby="tab-FBPB"
                          x-show="mode === 'FBPB' && !busy" @if($mode !== 'FBPB') x-cloak @endif @submit="submit($event)">
                        @csrf
                        <input type="hidden" name="mode" value="FBPB">

                        <div class="flex flex-1 flex-col">
                            <div class="cook-photo">
                                <div x-show="!preview" class="grid justify-items-center gap-1 px-10 py-8">
                                    <span class="font-display text-[27px]/[1.15]">Taruh foto makanan di sini</span>
                                    <span class="text-base">atau ketuk untuk memilih foto</span>
                                    <span class="text-sm text-[var(--soft)]">JPG, PNG, atau WEBP, maksimal 8 MB</span>
                                </div>
                                <img x-show="preview" x-cloak :src="preview" alt="Foto yang dipilih" class="max-h-[300px] max-w-full rounded-[4px] object-contain p-7">
                                <i class="top-3.5 left-3.5 border-t-4! border-l-4!"></i><i class="top-3.5 right-3.5 border-t-4! border-r-4!"></i><i class="bottom-3.5 left-3.5 border-b-4! border-l-4!"></i><i class="right-3.5 bottom-3.5 border-r-4! border-b-4!"></i>
                                <input type="file" name="photo" x-ref="photo" required accept="image/jpeg,image/png,image/webp" aria-label="Foto makanan"
                                       class="absolute inset-0 size-full cursor-pointer opacity-0" @change="showPhoto($el)">
                            </div>
                            <button type="button" class="kitchen-link min-h-11 self-start" x-show="preview" x-cloak @click="dropPhoto()">Hapus foto ini</button>
                            @error('photo')<p class="cook-error">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="cook-label" for="notes-FBPB">Catatan {!! $note !!}</label>
                            <input type="text" class="cook-input" id="notes-FBPB" name="notes" maxlength="300" value="{{ $old('FBPB', 'notes') }}" placeholder="Misalnya versi hemat untuk 2 porsi">
                        </div>
                        <button type="submit" class="btn-sun cook-submit">Buat resep dari foto</button>
                    </form>

                    <div class="cook-busy" x-ref="cooking" x-show="busy" x-cloak role="status">
                        <div class="cook-pot"><x-food.rice-cooker /></div>
                        <p class="mt-5 font-display text-[30px]/[1.1]">Sedang diracik</p>
                        <p class="mt-1.5 text-base text-[var(--soft)]" x-text="waiting"></p>
                    </div>
                </section>
            </div>
        </div>
    </section>
    <div data-ground="theme" class="h-[18px] bg-[var(--lip)]"></div>

    <div data-ground="theme" class="guest-wrap pb-[88px]" x-data="{ feed: 'for_you' }">
        <div class="home-below">
            <aside class="home-side">
                <div class="receipt home-receipt">
                    <h2 class="font-display text-[25px]/[1.1]">Jejak hemat</h2>
                    <p class="mt-[3px] mb-[18px] text-[15px] text-ink-soft">{{ $monthStats['month'] }}</p>
                    <dl class="space-y-[9px]">
                        @foreach(['Resep dibuat' => $monthStats['recipes'], 'Bahan sisa terpakai' => $monthStats['ingredients_used'], 'Rata-rata per resep' => $monthStats['avg_cost'] ? 'Rp ' . number_format($monthStats['avg_cost'], 0, ',', '.') : 'belum ada'] as $label => $value)
                            <div class="flex items-baseline justify-between gap-3"><dt>{{ $label }}</dt><dd class="font-bold whitespace-nowrap">{{ $value }}</dd></div>
                        @endforeach
                        <div class="{{ $dashed }} mt-4! flex items-baseline justify-between gap-3 pt-3.5"><dt class="font-bold">Sejak awal</dt><dd class="font-display text-[30px]/none">{{ $stats['total_generated'] }} resep</dd></div>
                    </dl>
                </div>

                @if(!$user->hasVerifiedEmail())
                    <div class="rounded-[3px] bg-[#ffe08a] px-5 pt-[18px] pb-3 text-base/normal text-ink">
                        <h2 class="font-bold">Emailmu belum diverifikasi</h2>
                        <p class="mt-[3px]">Verifikasi supaya akunmu bisa dipulihkan kalau lupa kata sandi.</p>
                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <button type="submit" class="min-h-11 cursor-pointer font-bold underline underline-offset-4">Kirim tautan verifikasi</button>
                        </form>
                    </div>
                @endif

                <div class="text-base/normal">
                    <p><span class="font-bold">Pola makanmu:</span> {{ \Illuminate\Support\Str::lower(implode(', ', $user->dietary_preferences ?: ['umum'])) }}</p>
                    <button type="button" class="kitchen-link min-h-11 text-base!" @click="$store.app.showPrefsModal = true">Ubah preferensi</button>
                </div>
            </aside>

            <!-- Community feed: recipes from other users (own recipes live on the Riwayat page) -->
            <section class="nav:pt-[52px]" aria-labelledby="community-title">
                <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2.5">
                    <h2 id="community-title" class="font-display text-[clamp(32px,3.2vw,42px)]/[1.05]">Resep dari komunitas</h2>
                    <a href="{{ route('community.index') }}" :href="'{{ route('community.index') }}' + (feed === 'for_you' ? '' : '?feed=' + feed)" class="kitchen-link text-base/[44px]!">Lihat semua</a>
                </div>
                <div role="tablist" aria-label="Urutan resep" class="mt-3.5 mb-6 flex flex-wrap gap-2">
                    @foreach($feedLabels as $key => $label)
                        <button type="button" role="tab" class="home-pill" @click="feed = '{{ $key }}'" aria-selected="{{ $key === 'for_you' ? 'true' : 'false' }}" :aria-selected="feed === '{{ $key }}' ? 'true' : 'false'">{{ $label }}</button>
                    @endforeach
                </div>
                @foreach($communityFeeds as $key => ['photo' => $photos, 'text' => $texts])
                    <div x-show="feed === '{{ $key }}'" @if($key !== 'for_you') x-cloak @endif>
                        @if($photos->isNotEmpty())
                            <div class="post-grid">
                                @foreach($photos as $recipe)<x-home-post :recipe="$recipe" />@endforeach
                            </div>
                        @elseif($texts->isEmpty())
                            <div class="rounded-md bg-[var(--paper)] px-6 py-7">
                                <h3 class="font-display text-2xl">Belum ada resep dari pengguna lain</h3>
                                <p class="mt-1.5 text-base text-[var(--soft)]">Begitu ada yang membuat resep, resepnya muncul di sini. Resepmu sendiri ada di Riwayat.</p>
                            </div>
                        @else
                            <div class="space-y-6">
                                @foreach($texts as $recipe)<x-home-post :recipe="$recipe" />@endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </section>
        </div>

        <!-- Recipes without a photo run across the page, below the photo cards -->
        @foreach($communityFeeds as $key => ['photo' => $photos, 'text' => $texts])
            @if($photos->isNotEmpty() && $texts->isNotEmpty())
                <div class="mt-7 space-y-6" x-show="feed === '{{ $key }}'" @if($key !== 'for_you') x-cloak @endif>
                    @foreach($texts as $recipe)<x-home-post :recipe="$recipe" />@endforeach
                </div>
            @endif
        @endforeach
    </div>

    <footer data-ground="theme" class="border-t border-[var(--dash)]">
        <div class="guest-wrap flex flex-wrap justify-between gap-x-8 gap-y-1.5 py-[22px] text-[15px] text-[var(--soft)]">
            <span>Masak cerdas, tanpa sisa.</span>
            <span>&copy; {{ date('Y') }} FoodCycle. Estimasi harga dan gizi dihitung oleh AI.</span>
        </div>
    </footer>
</div>
@endsection
