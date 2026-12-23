@props(['id', 'src', 'width', 'height'])

{{-- Filter that bends the backdrop along the rim of a glass control; $src is the displacement map. Used by <x-glass-layers lens="id">. --}}
<svg class="absolute size-0" aria-hidden="true">
    <filter id="{{ $id }}" x="0" y="0" width="100%" height="100%" primitiveUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
        <feImage href="{{ $src }}" x="0" y="0" width="{{ $width }}" height="{{ $height }}" preserveAspectRatio="none" result="map" {{ $attributes }}/>
        <feDisplacementMap in="SourceGraphic" in2="map" scale="64" xChannelSelector="R" yChannelSelector="G"/>
    </filter>
</svg>
