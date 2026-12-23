@props(['recipe'])

{{-- Community recipe on the dashboard: a photo card, or a wide slip with ingredient drawings when there is no photo.
     Save and share work through communityPost() (components/community/script). --}}
@php
    $link = route('community.show', $recipe->id);
    $saved = (bool) $recipe->saved_copy_id;
    $drawings = $recipe->image_path ? [] : \App\Support\FoodArt::forRecipe($recipe->ingredients);
@endphp
<x-community.script />
<article class="post"
         x-data="communityPost(@js([
            'id' => $recipe->id,
            'saved' => $saved,
            'saves' => (int) $recipe->saved_copies_count,
            'saveUrl' => route('community.save', $recipe->id),
            'shareUrl' => $link,
            'title' => $recipe->title,
         ]))"
         @community-saved.window="synced($event.detail)">
    <a href="{{ $link }}" class="block focus-visible:-outline-offset-3!">
        @if($recipe->image_path)
            <img src="{{ route('community.photo', $recipe->id) }}" alt="" loading="lazy" class="post-photo">
        @endif
        <div class="{{ $recipe->image_path ? 'px-[18px] pt-[18px]' : 'flex flex-wrap items-end gap-x-8 gap-y-4 px-[18px] pt-[22px] sm:px-[22px]' }}">
            <div class="min-w-0 flex-[1_1_340px]">
                <h3 class="post-title">{{ $recipe->title }}</h3>
                @if($recipe->description)<p class="post-text">{{ $recipe->description }}</p>@endif
                <p class="mt-2.5 text-base">
                    <span class="font-bold">{{ collect([$recipe->cooking_time, $recipe->formatted_cost])->filter()->join(', ') }}</span>
                    <span class="text-[var(--soft)]">dari {{ $recipe->user?->name ?? 'pengguna FoodCycle' }}</span>
                </p>
                @if($recipe->rec_reason)
                    <p class="post-reason"><x-icon d="M5 13l4 4L19 7" :width="3" class="size-4!" />{{ $recipe->rec_reason }}</p>
                @endif
            </div>
            @if($drawings)
                <div class="flex items-end gap-3" aria-hidden="true">
                    @foreach($drawings as $art)
                        <span class="w-[62px] sm:w-[74px]"><x-dynamic-component :component="'food.' . $art" /></span>
                    @endforeach
                </div>
            @endif
        </div>
    </a>

    <div class="mt-auto flex justify-between p-2">
        <form x-ref="fallback" method="POST" action="{{ route('community.save', $recipe->id) }}" @submit.prevent="toggle()">
            @csrf
            <button type="submit" class="post-action" :disabled="busy" aria-pressed="{{ $saved ? 'true' : 'false' }}" :aria-pressed="saved ? 'true' : 'false'">
                <svg class="size-[19px]" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="{{ $saved ? 'currentColor' : 'none' }}" :fill="saved ? 'currentColor' : 'none'" aria-hidden="true"><path d="M4.3 6.3a4.5 4.5 0 0 1 6.4 0L12 7.6l1.3-1.3a4.5 4.5 0 1 1 6.4 6.4L12 20.4l-7.7-7.7a4.5 4.5 0 0 1 0-6.4z"/></svg>
                <span x-text="saved ? 'Tersimpan' : 'Simpan'">{{ $saved ? 'Tersimpan' : 'Simpan' }}</span>
                <span x-show="saves > 0" @if(!$recipe->saved_copies_count) x-cloak @endif class="font-medium text-[var(--soft)]"
                      :aria-label="'disimpan ' + saves + ' kali'" x-text="saves">{{ (int) $recipe->saved_copies_count }}</span>
            </button>
        </form>
        <button type="button" class="post-action" @click="share()">
            <x-icon class="size-[19px]!" d="M8.7 13.3a3 3 0 1 1 0-2.6m0 2.6l6.6 3.3m-6.6-5.9l6.6-3.3m0 0a3 3 0 1 0 5.4-2.7 3 3 0 0 0-5.4 2.7zm0 9.2a3 3 0 1 0 5.4 2.7 3 3 0 0 0-5.4-2.7z" />
            <span x-text="copied ? 'Tautan disalin' : 'Bagikan'">Bagikan</span>
        </button>
    </div>
</article>
