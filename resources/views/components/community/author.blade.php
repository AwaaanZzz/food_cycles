@props(['recipe'])

{{-- Avatar (stable colour per person), name and time of a community recipe --}}
@php
    $name = $recipe->user?->name ?? 'Pengguna FoodCycle';
    $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($name, 0, 1));
    $avatarColors = [
        'bg-sky-100 text-sky-700 dark:bg-sky-900/60 dark:text-sky-300',
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300',
        'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300',
        'bg-rose-100 text-rose-700 dark:bg-rose-900/60 dark:text-rose-300',
        'bg-violet-100 text-violet-700 dark:bg-violet-900/60 dark:text-violet-300',
        'bg-teal-100 text-teal-700 dark:bg-teal-900/60 dark:text-teal-300',
    ];
    $avatarClass = $avatarColors[$recipe->user_id % count($avatarColors)];
@endphp
<div {{ $attributes->merge(['class' => 'flex min-w-0 items-center gap-2.5']) }}>
    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $avatarClass }}" aria-hidden="true">{{ $initial }}</span>
    <div class="min-w-0 leading-tight">
        <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $name }}</p>
        <time class="text-[11px] text-slate-400 dark:text-slate-500" datetime="{{ $recipe->created_at->toIso8601String() }}">{{ $recipe->created_at->diffForHumans() }}</time>
    </div>
</div>
