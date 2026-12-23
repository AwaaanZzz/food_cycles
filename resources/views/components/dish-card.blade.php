@props(['recipe'])

{{-- A recipe standing on the glass shelf of Riwayat or Tersimpan. $recipe->receipt says what is at home. --}}
@php
    $link = route('recipes.show', $recipe->id);
    $receipt = $recipe->receipt;
    $dish = \App\Support\FoodArt::dish($recipe->title, $receipt->items);
    $missing = $receipt->toBuyCount();
    $time = filled($recipe->cooking_time) && $recipe->cooking_time !== '-' ? $recipe->cooking_time : null;
@endphp
<article class="dish-slot">
    <div class="dish-card">
        <a href="{{ $link }}" class="dish-pic {{ $recipe->image_path ? '' : 'is-' . $dish['vessel'] }}" tabindex="-1" aria-hidden="true">
            @if($recipe->image_path)
                <img src="{{ $recipe->image_url }}" alt="" loading="lazy">
            @elseif(!$dish['foods'])
                <span class="dish-box"><x-food.wadah /></span>
            @else
                <span class="dish">
                    <span class="dish-foods">
                        @foreach($dish['foods'] as $food)<span><x-dynamic-component :component="$food === 'nasi' ? 'dish.nasi' : 'food.' . $food" /></span>@endforeach
                    </span>
                    <span class="dish-vessel"><x-dynamic-component :component="'dish.' . $dish['vessel']" /></span>
                </span>
            @endif
        </a>

        <form method="POST" action="{{ route('recipes.toggle-save', $recipe->id) }}" class="dish-heart" x-data="saveHeart(@js(route('recipes.toggle-save', $recipe->id)), @js($recipe->is_saved))" @submit.prevent="toggle()">
            @csrf
            <button type="submit" class="glass-pill" title="Simpan" aria-label="Simpan {{ $recipe->title }}" aria-pressed="{{ $recipe->is_saved ? 'true' : 'false' }}" :aria-pressed="saved ? 'true' : 'false'">
                <x-glass-layers lens="glass-lens-round" />
                <svg class="size-[22px]" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="{{ $recipe->is_saved ? 'currentColor' : 'none' }}" :fill="saved ? 'currentColor' : 'none'" aria-hidden="true"><path d="M4.3 6.3a4.5 4.5 0 0 1 6.4 0L12 7.6l1.3-1.3a4.5 4.5 0 1 1 6.4 6.4L12 20.4l-7.7-7.7a4.5 4.5 0 0 1 0-6.4z"/></svg>
            </button>
        </form>

        <div class="dish-text">
            <h3 class="dish-name" title="{{ $recipe->title }}"><a href="{{ $link }}">{{ $recipe->title }}</a></h3>
            <p class="dish-line mt-auto pt-[9px]">
                <span class="font-bold">{{ 'Rp' . "\u{00A0}" . number_format($receipt->total, 0, ',', '.') }}</span>
                @if($time)<span class="dish-soft">{{ $time }}</span>@endif
            </p>
            <p class="dish-line is-last">
                @if($receipt->isComplete())
                    <span class="dish-ready"><x-icon d="M5 13l4 4L19 7" :width="3.4" class="size-3.5! md:size-4!" />Bahan lengkap</span>
                @elseif($missing)
                    <span class="dish-soft">{{ $receipt->haveCount() ? 'Kurang' : 'Butuh' }} {{ $missing }} bahan</span>
                @endif
                @if($recipe->rating)
                    <span class="dish-star" role="img" aria-label="Nilaimu {{ $recipe->rating }} dari 5">
                        <svg class="size-3.5 md:size-4" viewBox="0 0 24 24" fill="#ffb224" stroke="#102848" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.8l2.8 6 6.5.8-4.8 4.5 1.3 6.5L12 17.4l-5.8 3.2 1.3-6.5L2.7 9.6l6.5-.8z"/></svg>{{ $recipe->rating }}
                    </span>
                @endif
            </p>
        </div>
    </div>
</article>
