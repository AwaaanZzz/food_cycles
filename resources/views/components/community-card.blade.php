@props(['recipe'])

{{-- Card for a recipe someone else generated (community feed). Expects ->rec_reason / ->saved_copy_id from CommunityRecommender. --}}
@php
    // My own recipe in the feed: open/save it like any of my recipes
    $own = (bool) ($recipe->is_own ?? false);
    $link = $own ? route('recipes.show', $recipe->id) : route('community.show', $recipe->id);
    $photo = $own ? $recipe->image_url : route('community.photo', $recipe->id);
    $saveUrl = $own ? route('recipes.toggle-save', $recipe->id) : route('community.save', $recipe->id);
    $isSaved = $own ? $recipe->is_saved : (bool) $recipe->saved_copy_id;
    $author = $recipe->user?->name ?? 'Pengguna FoodCycle';
    $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($author, 0, 1));
@endphp
<article class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-raised hover:border-brand-200 dark:hover:border-brand-800"
         x-data="{
            saved: @js($isSaved),
            saves: {{ (int) $recipe->saved_copies_count }},
            busy: false,
            async toggle() {
                if (this.busy) return;
                this.busy = true;
                try {
                    const res = await fetch('{{ $saveUrl }}', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.success) { this.saved = data.is_saved; if (data.saves !== undefined) this.saves = data.saves; }
                } catch (e) {
                    this.$refs.fallback.submit();
                } finally { this.busy = false; }
            }
         }">
    <a href="{{ $link }}" class="flex flex-1 flex-col focus-visible:outline-none">
        @if($recipe->image_path)
            <div class="relative aspect-[16/9] overflow-hidden bg-slate-100 dark:bg-slate-800">
                <img src="{{ $photo }}" alt="{{ $recipe->title }}" loading="lazy"
                     class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
            </div>
        @endif
        <div class="flex flex-1 flex-col p-5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex min-w-0 items-center gap-2">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[11px] font-bold text-brand-700 dark:bg-brand-900/60 dark:text-brand-300" aria-hidden="true">{{ $initial }}</span>
                    <span class="truncate text-xs font-semibold text-slate-700 dark:text-slate-200">{{ $own ? 'Anda' : $author }}</span>
                </div>
                <time class="shrink-0 text-[11px] text-slate-400 dark:text-slate-500" datetime="{{ $recipe->created_at->toDateString() }}">
                    {{ $recipe->created_at->diffForHumans() }}
                </time>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-1.5">
                <x-type-badge :type="$recipe->type" />
                @if($recipe->rec_reason)
                    <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:ring-emerald-800">
                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        {{ $recipe->rec_reason }}
                    </span>
                @endif
            </div>
            <h3 class="mt-2.5 font-semibold leading-snug text-slate-900 line-clamp-2 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-300">
                {{ $recipe->title }}
            </h3>
            @if($recipe->description)
                <p class="mt-1.5 text-xs leading-relaxed text-slate-500 line-clamp-2 dark:text-slate-400">{{ $recipe->description }}</p>
            @endif
            <div class="mt-auto flex items-center justify-between pt-4 text-xs">
                <span class="inline-flex items-center gap-1.5 text-slate-500 dark:text-slate-400">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ $recipe->cooking_time }}
                </span>
                <span class="font-semibold text-slate-900 dark:text-white">{{ $recipe->formatted_cost }}</span>
            </div>
        </div>
    </a>
    <div class="flex items-center justify-between border-t border-slate-100 px-5 py-2.5 dark:border-slate-800">
        <form x-ref="fallback" method="POST" action="{{ $saveUrl }}" @submit.prevent="toggle()">
            @csrf
            <button type="submit" :disabled="busy" :aria-pressed="saved"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold transition cursor-pointer"
                    :class="saved ? 'text-tomato-600 hover:text-tomato-700 dark:text-tomato-400' : 'text-slate-500 hover:text-tomato-600 dark:text-slate-400'">
                <svg class="h-4 w-4" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" :fill="saved ? 'currentColor' : 'none'" fill="{{ $isSaved ? 'currentColor' : 'none' }}" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                <span x-text="saved ? 'Tersimpan' : 'Simpan'">{{ $isSaved ? 'Tersimpan' : 'Simpan' }}</span>
            </button>
        </form>
        <span class="text-[11px] text-slate-400 dark:text-slate-500" x-show="saves > 0" x-cloak>
            Disimpan <span x-text="saves">{{ (int) $recipe->saved_copies_count }}</span>×
        </span>
    </div>
</article>
