@props(['recipe'])

{{-- Compact, tweet-like post for a community recipe without a photo --}}
@php
    $link = route('community.show', $recipe->id);
    $mainIngredients = collect($recipe->ingredients ?? [])
        ->map(fn ($i) => is_array($i) ? ($i['name'] ?? '') : (string) $i)
        ->filter()
        ->map(fn ($name) => \Illuminate\Support\Str::limit(trim(preg_replace('/\s*\(.*?\)/', '', $name)), 20))
        ->take(3);
@endphp
<x-community.script />
<article class="card group flex flex-col px-4 pt-3.5 pb-1.5 transition hover:border-brand-200 dark:hover:border-brand-800"
         x-data="communityPost(@js([
            'id' => $recipe->id,
            'saved' => (bool) $recipe->saved_copy_id,
            'saves' => (int) $recipe->saved_copies_count,
            'saveUrl' => route('community.save', $recipe->id),
            'shareUrl' => $link,
            'title' => $recipe->title,
         ]))"
         @community-saved.window="synced($event.detail)">

    <div class="flex items-start justify-between gap-2">
        <x-community.author :recipe="$recipe" />
        <x-type-badge :type="$recipe->type" class="shrink-0" />
    </div>

    <a href="{{ $link }}" class="mt-2.5 block focus-visible:outline-none">
        <h3 class="font-semibold leading-snug text-slate-900 line-clamp-2 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-300">{{ $recipe->title }}</h3>
        @if($recipe->description)
            <p class="mt-1 text-[13px] leading-relaxed text-slate-600 line-clamp-2 dark:text-slate-400">{{ $recipe->description }}</p>
        @endif
        <div class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-slate-500 dark:text-slate-400">
            @if($recipe->rec_reason)
                <span class="inline-flex items-center gap-1 font-semibold text-emerald-700 dark:text-emerald-400">
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    {{ $recipe->rec_reason }}
                </span>
            @endif
            <span class="inline-flex items-center gap-1">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ $recipe->cooking_time }}
            </span>
            <span class="font-semibold text-slate-900 dark:text-white">{{ $recipe->formatted_cost }}</span>
            @if($mainIngredients->isNotEmpty())
                <span class="truncate">{{ $mainIngredients->implode(' · ') }}</span>
            @endif
        </div>
    </a>

    <x-community.actions :recipe="$recipe" class="-mx-2 mt-1.5" />
</article>
