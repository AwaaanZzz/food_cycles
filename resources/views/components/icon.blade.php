@props(['d', 'width' => 1.9])

<svg {{ $attributes->merge(['class' => 'size-[22px] shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $width }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $d }}"/></svg>
