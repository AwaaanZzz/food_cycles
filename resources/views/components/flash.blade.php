{{-- One-time messages from the session: success, warning, error --}}
@php
    $flashStyles = [
        'success' => ['bg-emerald-50 text-emerald-900 ring-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-200 dark:ring-emerald-900', 'text-emerald-600 dark:text-emerald-400', 'M5 13l4 4L19 7'],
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
