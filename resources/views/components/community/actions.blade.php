@props(['recipe'])

{{-- Save (with count, like a "like") and share. Must sit inside an element using x-data="communityPost(...)". --}}
@php
    $isSaved = (bool) $recipe->saved_copy_id;
    $saves = (int) $recipe->saved_copies_count;
@endphp
<div {{ $attributes->merge(['class' => 'flex items-center justify-between']) }}>
    <form x-ref="fallback" method="POST" action="{{ route('community.save', $recipe->id) }}" @submit.prevent="toggle()">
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
