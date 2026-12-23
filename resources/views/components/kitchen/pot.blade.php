@props(['arts', 'shown'])

{{-- The red pot with what is picked in it. $arts = drawings that can go in, $shown = those in it before the script takes over. --}}
<div {{ $attributes->merge(['class' => 'pot']) }} aria-hidden="true">
    <div class="pot-foods">
        @foreach($arts as $art)
            <span x-show="foods.includes('{{ $art }}')" :style="{ order: foods.indexOf('{{ $art }}') }" @if(!$shown->contains($art)) style="display: none" @endif><x-dynamic-component :component="$art === 'nasi' ? 'dish.nasi' : 'food.' . $art" /></span>
        @endforeach
    </div>
    <x-dish.panci class="relative" />
</div>
