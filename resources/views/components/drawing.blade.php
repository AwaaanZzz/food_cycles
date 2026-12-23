@props(['viewBox' => '0 0 140 130', 'stroke' => 4, 'label' => null])

{{-- Shared SVG frame for the hand-drawn kitchen art: navy outline + flat colours, same style as the logo --}}
<svg {{ $attributes->merge(['class' => 'block h-auto w-full overflow-visible']) }} viewBox="{{ $viewBox }}" fill="none" stroke="#102848"
     stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round"
     @if($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>
    {{ $slot }}
</svg>
