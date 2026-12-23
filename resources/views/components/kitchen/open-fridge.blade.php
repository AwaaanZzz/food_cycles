{{-- An open fridge with ingredients, for the sign up page (the one that can be used is components/kitchen/fridge) --}}
@php
    // [drawing, left, bottom, width] in percent of the picture
    $inside = [['tahu', 35, 65.2, 24], ['telur', 65, 65.2, 24], ['tomat', 35, 36.6, 24], ['sawi', 65, 36.6, 22], ['ikan', 34, 6.4, 28], ['wortel', 66, 6.4, 24], ['botol', 9, 52.8, 14.5]];
@endphp
<div {{ $attributes->merge(['class' => 'relative aspect-[470/500]']) }} aria-hidden="true">
    <svg class="absolute inset-0 size-full overflow-visible" viewBox="0 0 470 500" fill="none" stroke="#102848" stroke-width="6" stroke-linejoin="round" stroke-linecap="round">
        <defs><linearGradient id="fridge-light" x2="0" y2="1"><stop stop-color="#fff"/><stop offset="1" stop-color="#D3E5F9"/></linearGradient></defs>
        {{-- Door, swung open to the left --}}
        <path d="M134 14 34 2C26 1 20 6 20 14V486C20 494 26 499 34 498L134 486Z" fill="#FFF6E6"/>
        <path d="M122 38 44 30V470L122 462Z" fill="#C6DCF4" stroke-width="5"/>
        <path d="M44 236 122 234V262L44 266ZM44 420 122 414V440L44 447Z" fill="#fff" stroke-width="5"/>
        {{-- Cabinet --}}
        <rect x="128" y="10" width="334" height="487" rx="24" fill="#FFF6E6"/>
        <rect x="150" y="32" width="290" height="439" rx="10" fill="url(#fridge-light)" stroke-width="5"/>
        <rect x="256" y="33" width="78" height="12" rx="5" fill="#FFE08A" stroke-width="4"/>
        <g stroke="none"><path d="M153 174H437V188H153ZM153 317H437V331H153Z" fill="#A9C9EE"/><path d="M153 172H437V177H153ZM153 315H437V320H153Z" fill="#fff"/></g>
    </svg>
    @foreach($inside as [$food, $left, $bottom, $width])
        <span class="absolute" style="left: {{ $left }}%; bottom: {{ $bottom }}%; width: {{ $width }}%"><x-dynamic-component :component="'food.' . $food" /></span>
    @endforeach
</div>
