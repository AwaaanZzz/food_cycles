@extends('layouts.app')

@section('title', $recipe->title . ' - FoodCycle')
@section('meta_title', $recipe->title)
@section('meta_description', \Illuminate\Support\Str::limit(trim($recipe->description . ' Estimasi biaya ' . $recipe->formatted_cost . ', ' . $recipe->cooking_time . '.'), 180))
@section('og_type', 'article')
@section('shell', 'bleed')
@php $community = $community ?? false; @endphp
@if(($public ?? false) && !$community && $recipe->image_path)
    @section('meta_image', route('recipes.public-photo', $recipe->share_token))
@endif
@if(!($public ?? false) || $community)
    @push('head')<meta name="robots" content="noindex">@endpush
@endif

@section('content')
{{-- Three viewers share this page: the owner ($mine), other users ($community), and anyone with the public link --}}
@php
    $mine = !($public ?? false);
    $rupiah = fn (int $amount) => number_format($amount, 0, ',', '.');
    $unit = fn (string $value) => preg_replace('/(\d)\s*(kkal|kcal|kal|mg|g)\b/iu', "$1\u{00A0}$2", $value);

    $facts = array_filter([
        'M12 7v5l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z' => $recipe->cooking_time,
        'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20a6.5 6.5 0 0 1 13 0M16 4.3a3.5 3.5 0 0 1 0 6.4M18 14.2a6.5 6.5 0 0 1 3.5 5.8' => $recipe->servings,
        'M12 21a6.5 6.5 0 0 0 6.5-6.5c0-4-3-5.5-3.5-9-3 1-4.5 3.5-4.5 6-1-.5-1.5-1.5-1.5-2.5-2 1.5-3.5 3.5-3.5 5.5A6.5 6.5 0 0 0 12 21z' => \Illuminate\Support\Str::ucfirst(\Illuminate\Support\Str::lower(str_replace('&', 'dan', (string) $recipe->difficulty))),
    ], fn ($value) => filled($value) && $value !== '-');

    $origin = ['fcai' => 'Dari bahan', 'fcbb' => 'Dari anggaran', 'fbpb' => 'Dari foto'][$recipe->type] ?? 'Resep';
    $photo = match (true) {
        !$recipe->image_path => null,
        $community => route('community.photo', $recipe->id),
        !$mine => route('recipes.public-photo', $recipe->share_token),
        default => $recipe->image_url,
    };
    $foods = \App\Support\FoodArt::shelf($receipt->items, $photo ? 3 : 6);

    $steps = array_values($recipe->steps ?? []);
    $tools = collect($recipe->cooking_tools)->filter()->map(fn ($tool) => \Illuminate\Support\Str::lower($tool))->values();
    $nutrition = collect(['calories' => 'Energi', 'protein' => 'Protein', 'carbs' => 'Karbohidrat', 'fat' => 'Lemak'])
        ->mapWithKeys(fn ($label, $key) => [$label => (string) ($recipe->nutrition[$key] ?? '-')]);

    $canRemake = $mine && !empty($recipe->source_input) && in_array($recipe->type, ['fcai', 'fcbb', 'fbpb'], true);
    $isSaved = $community ? (bool) ($savedCopyId ?? null) : (bool) $recipe->is_saved;
    $ticked = $receipt->toBuyCount() < count($receipt->items);
    $budget = $mine ? (int) ($recipe->source_input['budget'] ?? 0) : 0;
    $tick = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8.5 6.5 12 13 4.5"/></svg>';
@endphp
<div class="kitchen text-[17px]/[1.6]"
     x-data="recipePage(@js([
        'title' => $recipe->title,
        'items' => $receipt->items,
        'other' => $receipt->other,
        'total' => $receipt->total,
        'steps' => count($steps),
        'urls' => array_filter([
            'save' => $mine ? route('recipes.toggle-save', $recipe->id) : ($community ? route('community.save', $recipe->id) : null),
            'share' => $mine ? route('recipes.share', $recipe->id) : null,
            'community' => $mine && !$recipe->saved_from_id ? route('recipes.community', $recipe->id) : null,
        ]),
        'shareUrl' => $mine && $recipe->share_token ? route('recipes.public', $recipe->share_token) : null,
        'readOnly' => !$mine,
        'saved' => $isSaved,
        'listed' => (bool) $recipe->is_community,
        'rating' => $mine ? (int) $recipe->rating : 0,
     ]))">
    <div class="guest-wrap recipe-grid">

        <!-- What it is, and what goes in it -->
        <div class="recipe-hero">
            <div class="recipe-blue" data-ground="dark"></div>
            <div class="recipe-shelf" data-ground="theme"></div>

            <div class="mb-3 empty:hidden"><x-flash /></div>

            <p class="text-base/8">
                @if($community)
                    <a href="{{ route('community.index') }}" class="font-semibold underline underline-offset-5">Kembali ke komunitas</a>
                    <span class="mt-1 block text-[#e4eefc]">Resep dari <span class="font-bold text-white">{{ $recipe->user?->name ?? 'pengguna FoodCycle' }}</span>@if($recipe->saved_copies_count), disimpan {{ $recipe->saved_copies_count }} kali @endif</span>
                @elseif($mine)
                    <a href="{{ route('dashboard') }}" class="font-semibold underline underline-offset-5">Kembali ke beranda</a>
                @else
                    <span class="text-[#e4eefc]">Dibagikan lewat FoodCycle.</span>
                    <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="font-semibold underline underline-offset-5">Buat resepmu sendiri</a>
                @endif
            </p>
            <h1 class="recipe-title">{{ $recipe->title }}</h1>
            @if($recipe->description)<p class="mt-4 max-w-[34em] text-[18px]/[1.55] text-[#e4eefc]">{{ $recipe->description }}</p>@endif
            <ul class="recipe-facts">
                @foreach($facts as $icon => $fact)
                    <li><x-icon :d="$icon" :width="2.1" />{{ $fact }}</li>
                @endforeach
            </ul>

            <div class="recipe-actions" @click.outside="menu = false" @keydown.escape="menu = false">
                @if($steps)<button type="button" class="btn-sun" @click="start()">Mulai masak</button>@endif

                @if($mine || $community)
                    <button type="button" class="recipe-action" @click="toggleSaved()" aria-pressed="{{ $isSaved ? 'true' : 'false' }}" :aria-pressed="saved ? 'true' : 'false'">
                        <svg class="size-[21px]" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="{{ $isSaved ? 'currentColor' : 'none' }}" :fill="saved ? 'currentColor' : 'none'" aria-hidden="true"><path d="M4.3 6.3a4.5 4.5 0 0 1 6.4 0L12 7.6l1.3-1.3a4.5 4.5 0 1 1 6.4 6.4L12 20.4l-7.7-7.7a4.5 4.5 0 0 1 0-6.4z"/></svg>
                        <span x-text="saved ? 'Tersimpan' : 'Simpan'">{{ $isSaved ? 'Tersimpan' : 'Simpan' }}</span>
                    </button>
                @endif

                @unless($community)
                    <button type="button" class="recipe-action" @click="share()">
                        <x-icon class="size-[21px]!" d="M8.7 13.3a3 3 0 1 1 0-2.6m0 2.6l6.6 3.3m-6.6-5.9l6.6-3.3m0 0a3 3 0 1 0 5.4-2.7 3 3 0 0 0-5.4 2.7zm0 9.2a3 3 0 1 0 5.4 2.7 3 3 0 0 0-5.4-2.7z" />
                        <span x-text="copied === 'link' ? 'Tersalin' : 'Bagikan'">Bagikan</span>
                    </button>
                @endunless

                @if($canRemake)
                    <form method="POST" action="{{ route('recipes.regenerate', $recipe->id) }}" @submit="remaking = true">
                        @csrf
                        <button type="submit" class="recipe-action" :disabled="remaking" title="Buat resep lain dari masukan yang sama">
                            <x-icon class="size-[21px]!" ::class="remaking && 'animate-spin'" d="M4 5v5h5M20 19v-5h-5M5.5 14.5A7 7 0 0 0 18.7 15M18.5 9.5A7 7 0 0 0 5.3 9" />
                            <span x-text="remaking ? 'Meracik...' : 'Buat ulang'">Buat ulang</span>
                        </button>
                    </form>
                @endif

                @if($mine)
                    <button type="button" class="recipe-action" @click="menu = !menu" aria-expanded="false" :aria-expanded="menu ? 'true' : 'false'" aria-controls="recipe-menu" aria-label="Pilihan lain">
                        <x-icon class="size-[21px]!" d="M5 12h.01M12 12h.01M19 12h.01" :width="3.4" />
                        <span class="sm:hidden">Lainnya</span>
                    </button>
                    <div class="recipe-menu" id="recipe-menu" x-show="menu" x-cloak>
                        @unless($recipe->saved_from_id)
                            <button type="button" role="switch" @click="toggleListed()" :aria-checked="listed ? 'true' : 'false'">
                                <span>Tampil di komunitas
                                    <span class="block text-sm font-medium text-[var(--soft)]" x-text="listed ? 'Orang lain bisa melihat resep ini' : 'Hanya kamu yang bisa melihatnya'"></span>
                                </span>
                                <span class="recipe-switch"></span>
                            </button>
                        @endunless
                        <button type="button" x-show="shareUrl" @click="stopSharing()">Matikan tautan publik</button>
                        <form method="POST" action="{{ route('recipes.destroy', $recipe->id) }}" @submit="if (!confirm('Hapus resep ini?')) $event.preventDefault()">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[var(--alert)]">Hapus resep</button>
                        </form>
                    </div>
                @endif
            </div>
            <p class="mt-2 text-base font-semibold" role="status" x-show="notice" x-cloak x-text="notice"></p>

            <div class="recipe-foods">
                @if($photo)<img src="{{ $photo }}" alt="Foto {{ $recipe->title }}" class="recipe-photo">@endif
                @foreach($foods as $food)
                    <div class="recipe-food" aria-hidden="true">
                        <span class="recipe-food-art"><x-dynamic-component :component="'food.' . $food['art']" /></span>
                        <div class="recipe-food-lip">
                            <div class="recipe-food-tag"><span>{{ $food['name'] }}</span>@if($food['amount'])<span>{{ $food['amount'] }}</span>@endif</div>
                        </div>
                    </div>
                @endforeach
                @if(!$photo && !$foods)
                    <div class="mb-[70px] w-[210px] px-4 sm:px-0"><x-food.rice-cooker /></div>
                @endif
            </div>
        </div>

        <aside class="recipe-side">
            <!-- Ingredients and shopping list -->
            <div class="recipe-slip">
                <img src="{{ asset('images/mascot.png') }}" alt="" class="recipe-mascot">
                <section class="receipt recipe-receipt" data-ground="light" aria-labelledby="ingredients-title">
                    <h2 id="ingredients-title" class="font-display text-[30px]/[1.05]">Bahan</h2>
                    <p class="mt-[5px] text-[15px]/[1.45] text-ink-soft">
                        {{ $origin }}, <time datetime="{{ $recipe->created_at->toIso8601String() }}">{{ $recipe->created_at->translatedFormat('j F Y') }} pukul {{ $recipe->created_at->format('H.i') }}</time>.<br>
                        {{ $ticked ? 'Yang kamu punya sudah dicentang, cek lagi jumlahnya.' : 'Centang yang sudah ada di dapur.' }}
                    </p>

                    <ul class="mt-3.5">
                        @foreach($receipt->items as $i => $item)
                            <li>
                                <label class="recipe-item">
                                    <input type="checkbox" autocomplete="off" x-model="items[{{ $i }}].have" @checked($item['have'])>
                                    <span class="recipe-box">{!! $tick !!}</span>
                                    <span>
                                        <span class="recipe-item-name font-semibold">{{ $item['name'] }}</span>
                                        @if($item['amount'])<span class="block text-sm text-ink-soft">{{ $item['amount'] }}</span>@endif
                                    </span>
                                    @if($item['price'])<span class="recipe-item-price">{{ $rupiah($item['price']) }}</span>@endif
                                </label>
                            </li>
                        @endforeach
                    </ul>

                    <div class="recipe-sum">
                        @if($receipt->hasPrices())
                            @if($receipt->other)<div><span>Lain-lain</span><span>{{ $rupiah($receipt->other) }}</span></div>@endif
                            <div><span>Total bahan</span><span>{{ $rupiah($receipt->total) }}</span></div>
                            @if($budget)<div><span>Batas belanja</span><span>{{ $rupiah($budget) }}</span></div>@endif
                            <div><span>Sudah ada di dapur</span><span x-text="(atHome ? '−' : '') + rupiah(atHome)">{{ $ticked ? '−' : '' }}{{ $rupiah($receipt->total - $receipt->toBuyCost()) }}</span></div>
                            <div class="mt-[5px]" aria-live="polite">
                                <span class="font-bold" x-text="missing.length ? `Beli ${missing.length} bahan` : 'Tidak perlu belanja'">{{ $receipt->toBuyCount() ? 'Beli ' . $receipt->toBuyCount() . ' bahan' : 'Tidak perlu belanja' }}</span>
                                <span class="font-display text-[32px]/[1.1] whitespace-nowrap" x-text="'Rp ' + rupiah(toBuy)">Rp {{ $rupiah($receipt->toBuyCost()) }}</span>
                            </div>
                        @else
                            <div><span class="font-bold">Perkiraan total</span><span class="font-display text-[32px]/[1.1]">{{ $recipe->formatted_cost }}</span></div>
                        @endif
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2" x-show="missing.length">
                        <a class="recipe-button flex-[1_1_180px]" href="https://wa.me/" :href="'https://wa.me/?text=' + encodeURIComponent(list)" target="_blank" rel="noopener">Kirim ke WhatsApp</a>
                        <button type="button" class="recipe-button is-quiet flex-[1_1_110px]" @click="copy(list, 'list')" x-text="copied === 'list' ? 'Tersalin' : 'Salin'">Salin</button>
                    </div>
                    <p class="mt-4 text-sm/[1.45] text-ink-soft">Harga dan gizi dihitung AI sebagai perkiraan. Di pasar dekatmu bisa berbeda.</p>
                </section>
            </div>

            @if($nutrition->contains(fn ($value) => $value !== '-'))
                <section class="recipe-label" data-ground="light" aria-labelledby="nutrition-title">
                    <h2 id="nutrition-title" class="font-display text-[27px]/[1.05]">Informasi nilai gizi</h2>
                    <p class="mt-[3px] mb-[9px] text-[15px]">Per porsi</p>
                    <dl>
                        @foreach($nutrition as $label => $value)
                            <div><dt class="font-bold {{ $loop->first ? 'text-[19px]' : '' }}">{{ $label }}</dt><dd @class(['font-display text-[30px]/none' => $loop->first])>{{ $unit($value) }}</dd></div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if($mine)
                <!-- Private rating and note -->
                <form method="POST" action="{{ route('recipes.review', $recipe->id) }}" class="recipe-note">
                    @csrf
                    <h2 class="font-display text-[27px]/[1.1]">Catatan pribadi</h2>
                    <p class="mt-[5px] mb-2 text-base text-[var(--soft)]">Hanya kamu yang bisa melihatnya.</p>
                    <input type="hidden" name="rating" value="{{ (int) $recipe->rating }}" :value="rating">
                    <div class="-ml-[5px] flex items-center" role="group" aria-label="Nilai resep">
                        @for($star = 1; $star <= 5; $star++)
                            <button type="button" class="recipe-star {{ $recipe->rating >= $star ? 'is-on' : '' }}" :class="{ 'is-on': rating >= {{ $star }} }" @click="rating = rating === {{ $star }} ? 0 : {{ $star }}"
                                    aria-label="{{ $star }} bintang" :aria-pressed="rating === {{ $star }} ? 'true' : 'false'">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4L2.8 9.5l6.4-.8z"/></svg>
                            </button>
                        @endfor
                        <span class="ml-2 text-base font-semibold whitespace-nowrap" x-text="rating ? rating + ' dari 5' : 'Belum dinilai'">{{ $recipe->rating ? $recipe->rating . ' dari 5' : 'Belum dinilai' }}</span>
                    </div>
                    <textarea class="recipe-lines" name="user_notes" rows="3" maxlength="1000" aria-label="Catatan" placeholder="Misalnya kurangi garam">{{ old('user_notes', $recipe->user_notes) }}</textarea>
                    @error('user_notes')<p class="mt-1.5 text-[15px] font-semibold text-[var(--alert)]">{{ $message }}</p>@enderror
                    <button type="submit" class="recipe-button mt-[18px] dark:bg-slate-50 dark:text-ink dark:hover:bg-white">Simpan catatan</button>
                </form>
            @endif
        </aside>

        <!-- Cooking, one step at a time -->
        <div class="recipe-main" x-ref="steps">
            <div class="flex flex-wrap items-baseline justify-between gap-x-5 gap-y-1">
                <h2 class="font-display text-[clamp(32px,3.2vw,42px)]/[1.05]">Cara memasak</h2>
                @if($steps)<span class="font-bold" aria-live="polite" x-text="progress">Langkah 1 dari {{ count($steps) }}</span>@endif
            </div>
            @if($tools->isNotEmpty())<p class="mt-2">Siapkan {{ $tools->count() === 2 ? $tools->join(' dan ') : $tools->join(', ', ', dan ') }}.</p>@endif

            @if($steps)
                <div class="recipe-bars" aria-hidden="true">
                    @foreach($steps as $i => $text)<i :class="{ 'is-done': step > {{ $i }} }"></i>@endforeach
                </div>
                <ol>
                    @foreach($steps as $i => $text)
                        <li class="recipe-step" data-state="{{ $i === 0 ? 'now' : 'todo' }}" :data-state="state({{ $i }})" :aria-current="step === {{ $i }} ? 'step' : null">
                            <button type="button" class="recipe-step-text" @click="step !== {{ $i }} && go({{ $i }})">
                                <span class="recipe-number"><span>{{ $i + 1 }}</span>{!! $tick !!}</span>
                                <span>{{ $text }}</span>
                            </button>
                            <button type="button" class="btn-sun" data-next @click="go({{ $i + 1 }})">{{ $loop->last ? 'Selesai' : 'Lanjut' }}</button>
                        </li>
                    @endforeach
                </ol>
                <div class="mt-2 mb-2.5 flex scroll-mb-[100px] flex-wrap items-center gap-x-[26px] gap-y-3.5 rounded-md bg-[var(--paper)] px-6 py-[30px] sm:px-8" x-show="step >= {{ count($steps) }}" x-cloak data-finished>
                    <div class="flex-[1_1_280px]">
                        <p class="font-display text-[34px]/[1.05]">Selamat makan!</p>
                        @if($mine)<p class="mt-2">Beri nilai di Catatan pribadi supaya kamu ingat rasanya.</p>@endif
                    </div>
                    <button type="button" class="kitchen-link min-h-11 text-base!" @click="go(0)">Ulangi dari awal</button>
                </div>
            @else
                <p class="mt-4">Resep ini tidak punya langkah memasak.</p>
            @endif

            @if($recipe->tips)
                <section class="mt-[34px] rounded-[3px] bg-[#ffe08a] px-5 pt-[22px] pb-6 text-[18px]/[1.55] text-ink sm:px-[26px]" data-ground="light">
                    <h2 class="mb-1 font-display text-[25px]/[1.1]">Tips dari chef</h2>
                    {{ $recipe->tips }}
                </section>
            @endif
        </div>
    </div>

    <footer class="mt-[88px] border-t border-[var(--dash)]">
        <div class="guest-wrap flex flex-wrap justify-between gap-x-8 gap-y-1.5 py-[22px] text-[15px] text-[var(--soft)]">
            <span>Masak cerdas, tanpa sisa.</span>
            <span>&copy; {{ date('Y') }} FoodCycle. Estimasi harga dan gizi dihitung oleh AI.</span>
        </div>
    </footer>
</div>
@endsection
