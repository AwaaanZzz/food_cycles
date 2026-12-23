{{-- One-time messages from the session.
     success: floats under the header and leaves by itself after 5 seconds (it waits while the mouse or keyboard is on it).
     warning, error: stay in the page until closed, because they say what went wrong or what to do. --}}
@if(session('success'))
    <template x-data x-teleport="body">
        <div x-data="{ show: false, timer: 0, wait() { this.timer = setTimeout(() => this.show = false, 5000) } }"
             x-init="$nextTick(() => { show = true; wait() })" x-show="show" x-cloak role="status"
             @mouseenter="clearTimeout(timer)" @mouseleave="wait()" @focusin="clearTimeout(timer)" @focusout="wait()"
             x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 motion-safe:-translate-y-3" x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 motion-safe:-translate-y-3"
             class="fixed inset-x-3 top-[90px] z-[45] mx-auto flex w-fit max-w-lg items-start gap-3 rounded-2xl bg-emerald-50 py-3 pr-2.5 pl-4 text-[15px]/6 font-medium text-emerald-950 shadow-[0_18px_40px_-14px_rgb(6_24_62/0.6)] ring-1 ring-emerald-200 ring-inset dark:bg-emerald-950 dark:text-emerald-100 dark:ring-emerald-800">
            <svg class="mt-0.5 size-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <p class="min-w-0">{{ session('success') }}</p>
            <button type="button" @click="show = false" class="shrink-0 cursor-pointer rounded-md p-1 opacity-60 hover:opacity-100" aria-label="Tutup notifikasi">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </template>
@endif
@php
    $flashStyles = [
        'warning' => ['bg-amber-50 text-amber-900 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-200 dark:ring-amber-900', 'text-amber-600 dark:text-amber-400', 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z'],
        'error' => ['bg-rose-50 text-rose-900 ring-rose-200 dark:bg-rose-950/40 dark:text-rose-200 dark:ring-rose-900', 'text-rose-600 dark:text-rose-400', 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
@endphp
@foreach($flashStyles as $key => [$box, $iconColor, $iconPath])
    @if(session($key))
    <div x-data="{ show: true }" x-show="show" x-transition.opacity role="{{ $key === 'error' ? 'alert' : 'status' }}"
         class="mt-4 flex items-start gap-3 rounded-xl px-4 py-3 text-sm ring-1 ring-inset {{ $box }}">
        <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $iconColor }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/></svg>
        <p class="flex-1 font-medium">{{ session($key) }}</p>
        <button type="button" @click="show = false" class="-m-1 rounded-md p-1 opacity-60 hover:opacity-100 cursor-pointer" aria-label="Tutup notifikasi">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    @endif
@endforeach
