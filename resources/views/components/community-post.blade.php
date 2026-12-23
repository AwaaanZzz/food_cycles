@props(['recipe', 'feed' => 'for_you', 'lead' => false])

{{-- Recipe from another user, as ranked by CommunityRecommender. $lead = the large card at the start of a feed.
     Save, share and "Kenapa resep ini?" work through communityPost() (components/community/script). --}}
@php
    $link = route('community.show', $recipe->id);
    $saved = (bool) $recipe->saved_copy_id;
    $saves = (int) $recipe->saved_copies_count;
    $receipt = $recipe->receipt;
    $rupiah = fn (int $amount) => 'Rp' . "\u{00A0}" . number_format($amount, 0, ',', '.');
    $points = fn (float $value) => number_format($value, $value == (int) $value ? 0 : 1, ',', '.');

    // Without a photo, the ingredients stand on a fridge shelf
    $drawings = $recipe->image_path ? [] : (array_column(\App\Support\FoodArt::shelf($receipt->items, 3), 'art') ?: [\App\Support\FoodArt::FALLBACK]);

    // What is at home and what is left to buy
    $all = count($receipt->items);
    $have = $receipt->haveCount();
    $home = match (true) {
        $have === 0 => 'Butuh ' . $all . ' bahan',
        $have === $all => 'Punya semua ' . $all . ' bahannya',
        default => 'Punya ' . $have . ' dari ' . $all . ' bahan',
    };
    $buy = $have < $all && $receipt->hasPrices() ? $rupiah($receipt->toBuyCost()) : null;

    // "Terbaru" and "Populer" are plain orders, so only "Untuk kamu" explains a score
    [$why, $icon] = match ($feed) {
        'latest' => ['Dibuat ' . $recipe->created_at->diffForHumans(), 'time'],
        'popular' => [$saves ? 'Disimpan ' . $saves . ' kali' : null, 'saves'],
        default => [$recipe->rec_reason, $recipe->rec_signal],
    };
    $icons = [
        'stock' => 'M4 8l8-4 8 4v8l-8 4-8-4zM4 8l8 4 8-4M12 12v8',
        'saves' => 'M4.3 6.3a4.5 4.5 0 0 1 6.4 0L12 7.6l1.3-1.3a4.5 4.5 0 1 1 6.4 6.4L12 20.4l-7.7-7.7a4.5 4.5 0 0 1 0-6.4z',
        'cost' => 'M4 6.5h16v11H4zM12 14.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zM7 12h.01M17 12h.01',
        'time' => 'M12 7v5l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z',
    ];
    $explained = $feed === 'for_you' && $recipe->rec_points;
@endphp
<x-community.script />
<article class="post {{ $lead ? 'is-lead' : '' }}"
         x-data="communityPost(@js([
            'id' => $recipe->id,
            'saved' => $saved,
            'saves' => $saves,
            'saveUrl' => route('community.save', $recipe->id),
            'shareUrl' => $link,
            'title' => $recipe->title,
         ]))"
         @community-saved.window="synced($event.detail)">
    <div class="post-pic">
        <a href="{{ $link }}" class="post-cover" tabindex="-1" aria-hidden="true">
            @if($recipe->image_path)
                <img src="{{ route('community.photo', $recipe->id) }}" alt="" loading="lazy">
            @else
                @foreach($drawings as $art)<span><x-dynamic-component :component="'food.' . $art" /></span>@endforeach
            @endif
        </a>
        @if($explained)
            <div class="post-score" id="why-{{ $recipe->id }}" x-show="asked" x-cloak x-transition.opacity.duration.150ms>
                <div class="receipt">
                    <p class="mb-1 font-display text-[21px]/[1.2]">Kenapa resep ini?</p>
                    <dl>
                        @foreach($recipe->rec_points as $label => $value)
                            <div><dt>{{ $label }}</dt><dd class="font-bold">{{ $points($value) }}</dd></div>
                        @endforeach
                        <div class="post-total"><dt class="font-bold">Skor</dt><dd class="font-display">{{ $points($recipe->rec_score) }}</dd></div>
                    </dl>
                </div>
            </div>
        @endif
    </div>

    <div class="post-body">
        <h3 class="post-title"><a href="{{ $link }}">{{ $recipe->title }}</a></h3>
        <p class="mt-1.5 text-base/normal">
            <span class="font-bold">{{ collect([$recipe->cooking_time, $rupiah($receipt->total)])->filter(fn ($fact) => filled($fact) && $fact !== '-')->join(', ') }}</span>
            <span class="text-[var(--soft)]">dari {{ $recipe->user?->name ?? 'pengguna FoodCycle' }}</span>
        </p>
        @if(!$lead && $all)
            @if($have)
                <div class="post-bars" aria-hidden="true">
                    @for($i = 0; $i < $all; $i++)<i @class(['is-have' => $i < $have])></i>@endfor
                </div>
            @endif
            <p class="text-base/[1.4] {{ $have ? '' : 'mt-2.5' }}">{{ $home }}@if($have && $buy), tinggal belanja <span class="font-bold">{{ $buy }}</span>@endif</p>
        @endif
        @if($why)
            <p class="post-why"><x-icon :d="$icons[$icon]" :width="2.1" class="size-[21px]!" /><span @if($feed === 'popular') x-text="'Disimpan ' + saves + ' kali'" @endif>{{ $why }}</span></p>
        @endif
        @if($explained)
            <button type="button" class="kitchen-link mt-1 min-h-8 self-start" @click="asked = !asked" aria-expanded="false" :aria-expanded="asked ? 'true' : 'false'" aria-controls="why-{{ $recipe->id }}"
                    x-text="asked ? 'Tutup' : 'Kenapa resep ini?'">Kenapa resep ini?</button>
        @endif
        @if($lead)
            <a href="{{ $link }}" class="btn-sun mt-3.5 self-start px-[22px]!">Lihat resepnya</a>
        @endif

        <div class="-mx-2.5 mt-auto flex justify-between pt-2">
            <form x-ref="fallback" method="POST" action="{{ route('community.save', $recipe->id) }}" @submit.prevent="toggle()">
                @csrf
                <button type="submit" class="post-action" :disabled="busy" aria-pressed="{{ $saved ? 'true' : 'false' }}" :aria-pressed="saved ? 'true' : 'false'">
                    <svg class="size-[19px]" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="{{ $saved ? 'currentColor' : 'none' }}" :fill="saved ? 'currentColor' : 'none'" aria-hidden="true"><path d="{{ $icons['saves'] }}"/></svg>
                    <span x-text="saved ? 'Tersimpan' : 'Simpan'">{{ $saved ? 'Tersimpan' : 'Simpan' }}</span>
                    <span x-show="saves > 0" @if(!$saves) x-cloak @endif class="font-medium text-[var(--soft)]" role="img"
                          :aria-label="'disimpan ' + saves + ' kali'" x-text="saves">{{ $saves }}</span>
                </button>
            </form>
            <button type="button" class="post-action" @click="share()">
                <x-icon class="size-[19px]!" d="M8.7 13.3a3 3 0 1 1 0-2.6m0 2.6l6.6 3.3m-6.6-5.9l6.6-3.3m0 0a3 3 0 1 0 5.4-2.7 3 3 0 0 0-5.4 2.7zm0 9.2a3 3 0 1 0 5.4 2.7 3 3 0 0 0-5.4-2.7z" />
                <span x-text="copied ? 'Tautan disalin' : 'Bagikan'">Bagikan</span>
            </button>
        </div>
    </div>

    @if($lead && $all)
        {{-- Every ingredient on a shelf: in colour when it is at home, a shadow when it still has to be bought --}}
        <div class="post-strip {{ $all > 6 ? 'is-long' : '' }}">
            <p class="font-bold">{{ $home }}</p>
            <ul class="post-items" aria-label="Bahan">
                @foreach(collect($receipt->items)->sortByDesc('have')->take(10) as $item)
                    <li title="{{ $item['name'] }}" @class(['is-missing' => $have && !$item['have']])>
                        <x-dynamic-component :component="'food.' . \App\Support\FoodArt::for($item['name'])" />
                        <span class="sr-only">{{ $item['name'] }}@if($have && !$item['have']), belum punya @endif</span>
                    </li>
                @endforeach
            </ul>
            @if($have === $all)
                <p>Tidak perlu belanja</p>
            @elseif($buy)
                <p>{{ $have ? 'Tinggal belanja' : 'Belanja sekitar' }} <span class="font-bold">{{ $buy }}</span></p>
            @endif
        </div>
    @endif
</article>
