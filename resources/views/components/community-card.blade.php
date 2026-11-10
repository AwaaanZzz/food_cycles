@props(['recipe'])

{{-- Community feed card. Expects ->rec_reason / ->is_own / ->saved_copy_id from CommunityRecommender. --}}
@php
    // My own recipe in the feed: open/save it like any of my recipes
    $own = (bool) ($recipe->is_own ?? false);
    $link = $own ? route('recipes.show', $recipe->id) : route('community.show', $recipe->id);
    $shareLink = route('community.show', $recipe->id);
    $photo = $recipe->image_path ? ($own ? $recipe->image_url : route('community.photo', $recipe->id)) : null;
    $saveUrl = $own ? route('recipes.toggle-save', $recipe->id) : route('community.save', $recipe->id);
    $isSaved = $own ? (bool) $recipe->is_saved : (bool) $recipe->saved_copy_id;
    $saves = (int) $recipe->saved_copies_count;

    $author = $own ? 'Anda' : ($recipe->user?->name ?? 'Pengguna FoodCycle');
    $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($recipe->user?->name ?? 'F', 0, 1));
    // Stable colour per person so authors are easy to tell apart
    $avatarColors = [
        'bg-sky-100 text-sky-700 dark:bg-sky-900/60 dark:text-sky-300',
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300',
        'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300',
        'bg-rose-100 text-rose-700 dark:bg-rose-900/60 dark:text-rose-300',
        'bg-violet-100 text-violet-700 dark:bg-violet-900/60 dark:text-violet-300',
        'bg-teal-100 text-teal-700 dark:bg-teal-900/60 dark:text-teal-300',
    ];
    $avatarClass = $own ? 'bg-brand-600 text-white' : $avatarColors[$recipe->user_id % count($avatarColors)];

    // Cover for recipes without a photo: type colour + icon + a few main ingredients
    [$coverBg, $coverIcon, $coverIconPath] = match ($recipe->type) {
        'fcbb' => ['from-amber-50 to-amber-100 dark:from-amber-950/50 dark:to-amber-900/30', 'text-amber-500', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        'fbpb' => ['from-violet-50 to-violet-100 dark:from-violet-950/50 dark:to-violet-900/30', 'text-violet-500', 'M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z M15 13a3 3 0 11-6 0 3 3 0 016 0z'],
        default => ['from-brand-50 to-brand-100 dark:from-brand-950/50 dark:to-brand-900/30', 'text-brand-500', 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z'],
    };
    $mainIngredients = collect($recipe->ingredients ?? [])
        ->map(fn ($i) => is_array($i) ? ($i['name'] ?? '') : (string) $i)
        ->filter()
        ->map(fn ($name) => \Illuminate\Support\Str::limit(trim(preg_replace('/\s*\(.*?\)/', '', $name)), 18))
        ->take(3);
@endphp
<article class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-raised hover:border-brand-200 dark:hover:border-brand-800"
         x-data="{
            id: {{ $recipe->id }},
            saved: @js($isSaved),
            saves: {{ $saves }},
            busy: false,
            copied: false,
            async toggle() {
                if (this.busy) return;
                this.busy = true;
                try {
                    const res = await fetch('{{ $saveUrl }}', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.success) {
                        // Keep every copy of this card (other feed tabs) in sync
                        $dispatch('community-saved', { id: this.id, saved: data.is_saved, saves: data.saves ?? this.saves });
                    }
                } catch (e) {
                    this.$refs.fallback.submit();
                } finally { this.busy = false; }
            },
            async share() {
                const url = @js($shareLink);
                if (navigator.share) {
                    try { await navigator.share({ title: @js($recipe->title), text: 'Coba resep ini di FoodCycle!', url }); return; } catch (e) { if (e.name === 'AbortError') return; }
                }
                try { await navigator.clipboard.writeText(url); } catch (e) { window.prompt('Salin tautan ini:', url); }
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            }
         }"
         @community-saved.window="if ($event.detail.id === id) { saved = $event.detail.saved; saves = $event.detail.saves; }">

    <!-- Author header (who made it, when) -->
    <div class="flex items-center justify-between gap-2 px-4 py-3">
        <div class="flex min-w-0 items-center gap-2.5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $avatarClass }}" aria-hidden="true">{{ $initial }}</span>
            <div class="min-w-0 leading-tight">
                <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $author }}</p>
                <time class="text-[11px] text-slate-400 dark:text-slate-500" datetime="{{ $recipe->created_at->toIso8601String() }}">{{ $recipe->created_at->diffForHumans() }}</time>
            </div>
        </div>
        <x-type-badge :type="$recipe->type" class="shrink-0" />
    </div>

    <a href="{{ $link }}" class="flex flex-1 flex-col focus-visible:outline-none">
        <!-- Cover: photo, or a type-coloured cover with the main ingredients -->
        <div class="relative aspect-[16/9] overflow-hidden bg-slate-100 dark:bg-slate-800">
            @if($photo)
                <img src="{{ $photo }}" alt="{{ $recipe->title }}" loading="lazy"
                     class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
            @else
                <div class="flex h-full w-full flex-col items-center justify-center gap-3 bg-gradient-to-br px-4 {{ $coverBg }}">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/80 shadow-sm dark:bg-slate-900/60">
                        <svg class="h-6 w-6 {{ $coverIcon }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $coverIconPath }}"/></svg>
                    </span>
                    @if($mainIngredients->isNotEmpty())
                        <div class="flex flex-wrap justify-center gap-1.5">
                            @foreach($mainIngredients as $ingredient)
                                <span class="rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-medium text-slate-600 shadow-sm dark:bg-slate-900/60 dark:text-slate-300">{{ $ingredient }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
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

    <!-- Actions: save (with count, like a "like") and share -->
    <div class="mt-3 flex items-center justify-between border-t border-slate-100 px-2 py-1.5 dark:border-slate-800">
        <form x-ref="fallback" method="POST" action="{{ $saveUrl }}" @submit.prevent="toggle()">
            @csrf
            <button type="submit" :disabled="busy" :aria-pressed="saved"
                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition cursor-pointer hover:bg-tomato-50 dark:hover:bg-tomato-950/30"
                    :class="saved ? 'text-tomato-600 dark:text-tomato-400' : 'text-slate-600 hover:text-tomato-600 dark:text-slate-300'">
                <svg class="h-[18px] w-[18px] transition" :class="saved && 'scale-110'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" :fill="saved ? 'currentColor' : 'none'" fill="{{ $isSaved ? 'currentColor' : 'none' }}" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                <span x-text="saved ? 'Tersimpan' : 'Simpan'">{{ $isSaved ? 'Tersimpan' : 'Simpan' }}</span>
                <span x-show="saves > 0" @if($saves === 0) x-cloak @endif
                      class="rounded-full bg-slate-100 px-1.5 text-[11px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                      :aria-label="'Disimpan ' + saves + ' kali oleh pengguna lain'"
                      x-text="saves">{{ $saves }}</span>
            </button>
        </form>
        <button type="button" @click="share()"
                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-500 transition cursor-pointer hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
            <span x-text="copied ? 'Tautan disalin' : 'Bagikan'">Bagikan</span>
        </button>
    </div>
</article>
