@props(['recipe'])

{{-- Community photo card (another user's recipe with a photo). Recipes without a photo use <x-community-tweet>. --}}
@php $link = route('community.show', $recipe->id); @endphp
<x-community.script />
<article class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-raised hover:border-brand-200 dark:hover:border-brand-800"
         x-data="communityPost(@js([
            'id' => $recipe->id,
            'saved' => (bool) $recipe->saved_copy_id,
            'saves' => (int) $recipe->saved_copies_count,
            'saveUrl' => route('community.save', $recipe->id),
            'shareUrl' => $link,
            'title' => $recipe->title,
         ]))"
         @community-saved.window="synced($event.detail)">

    <!-- Author header (who made it, when) -->
    <div class="flex items-center justify-between gap-2 px-4 py-3">
        <x-community.author :recipe="$recipe" />
        <x-type-badge :type="$recipe->type" class="shrink-0" />
    </div>

    <a href="{{ $link }}" class="flex flex-1 flex-col focus-visible:outline-none">
        <div class="relative aspect-[16/9] overflow-hidden bg-slate-100 dark:bg-slate-800">
            @if($recipe->image_path)
                <img src="{{ route('community.photo', $recipe->id) }}" alt="{{ $recipe->title }}" loading="lazy"
                     class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
            @endif
            @if($recipe->rec_reason)
                <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-emerald-600/95 px-2.5 py-1 text-[11px] font-semibold text-white shadow-sm">
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    {{ $recipe->rec_reason }}
                </span>
            @endif
        </div>

        <div class="flex flex-1 flex-col px-4 pt-3.5">
            <h3 class="min-h-[2lh] font-semibold leading-snug text-slate-900 line-clamp-2 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-300">
                {{ $recipe->title }}
            </h3>
            <p class="mt-1 min-h-[2lh] text-xs leading-relaxed text-slate-500 line-clamp-2 dark:text-slate-400">{{ $recipe->description }}</p>
            <div class="mt-auto flex items-center justify-between pt-3 text-xs">
                <span class="inline-flex items-center gap-1.5 text-slate-500 dark:text-slate-400">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ $recipe->cooking_time }}
                </span>
                <span class="font-semibold text-slate-900 dark:text-white">{{ $recipe->formatted_cost }}</span>
            </div>
        </div>
    </a>

    <x-community.actions :recipe="$recipe" class="mt-3 border-t border-slate-100 px-2 py-1.5 dark:border-slate-800" />
</article>
