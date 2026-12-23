@props(['sky'])

{{-- Kitchen window by day, by night, or half of each: the three themes --}}
@php $id = 'window-' . $sky; @endphp
<x-drawing viewBox="0 0 120 104" :attributes="$attributes">
    <defs><clipPath id="{{ $id }}"><path d="M60 10H110V84H60Z"/></clipPath></defs>
    @if($sky !== 'dark')
        <path d="M10 10H110V84H10Z" fill="#8FC4FA" stroke="none"/>
        <circle cx="38" cy="34" r="11" fill="#FFC93C" stroke-width="3.5"/>
        <path d="M10 70C28 54 44 60 58 68 76 56 94 58 110 68V84H10Z" fill="#6DB866" stroke-width="3.5"/>
    @endif
    @if($sky !== 'light')
        <g @if($sky === 'system') clip-path="url(#{{ $id }})" @endif>
            <path d="M10 10H110V84H10Z" fill="#17325F" stroke="none"/>
            <path d="M88 22C80 24 76 32 79 40 82 47 90 50 97 47 92 54 80 55 73 48 65 39 70 24 88 22Z" fill="#FFE9B0" stroke-width="3.5"/>
            <path d="M26 26V27M44 40V41M30 52V53M102 24V25" stroke="#FFE9B0" stroke-width="5"/>
            <path d="M10 70C28 54 44 60 58 68 76 56 94 58 110 68V84H10Z" fill="#2B5A48" stroke-width="3.5"/>
        </g>
    @endif
    <path d="M10 10H110V84H10ZM60 10V84M10 47H110" stroke="#102848" stroke-width="9"/><path d="M10 10H110V84H10ZM60 10V84M10 47H110" stroke="#FFF6E6" stroke-width="3"/>
    <rect x="3" y="86" width="114" height="13" rx="5" fill="#FFF6E6"/>
</x-drawing>
