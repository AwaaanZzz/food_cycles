@props(['sticky' => false, 'mascot' => false])

{{-- Floating glass header for guest pages. Slot = links on the right (use .glass-cta for the button).
     Styles: resources/css/guest.css, behaviour: resources/js/glass-bar.js --}}
<div class="glass-float {{ $sticky ? 'is-sticky' : '' }}"
     x-data="glassBar({ wide: '{{ asset('images/glass-wide.png') }}', narrow: '{{ asset('images/glass-narrow.png') }}' })">
    {{-- Displacement map that bends the backdrop along the rim of the capsule --}}
    <svg class="absolute size-0" aria-hidden="true">
        <filter id="glass-lens" x="0" y="0" width="100%" height="100%" primitiveUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
            <feImage x-ref="map" href="{{ asset('images/glass-wide.png') }}" x="0" y="0" width="1188" height="64" preserveAspectRatio="none" result="map"/>
            <feDisplacementMap in="SourceGraphic" in2="map" scale="64" xChannelSelector="R" yChannelSelector="G"/>
        </filter>
    </svg>

    <header x-ref="bar" class="glass-bar" :class="lens && 'has-lens'" data-tone="dark" :data-tone="tone">
        <span class="glass-lens" aria-hidden="true"></span>
        <span class="glass-frost" aria-hidden="true"></span>
        <span class="glass-shine" aria-hidden="true"></span>

        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 focus-visible:rounded focus-visible:outline-3 focus-visible:outline-sun" aria-label="FoodCycle, halaman depan">
            @if($mascot)<img src="{{ asset('images/mascot.png') }}" alt="" class="h-11 w-auto select-none">@endif
            <img src="{{ asset('images/brand-text.png') }}" alt="FoodCycle" class="w-auto select-none {{ $mascot ? 'h-[34px]' : 'h-10' }}">
        </a>

        <div class="flex items-center gap-1">
            <button type="button" x-ref="probe" class="glass-button" @click="$store.app.toggleTheme()"
                    :aria-label="$store.app.isDark ? 'Beralih ke mode terang' : 'Beralih ke mode gelap'" aria-label="Ganti mode terang atau gelap">
                <svg x-show="$store.app.isDark" x-cloak class="size-[22px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                <svg x-show="!$store.app.isDark" class="size-[22px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
            </button>
            {{ $slot }}
        </div>
    </header>
</div>
