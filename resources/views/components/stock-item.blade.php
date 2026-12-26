@props(['item'])

{{-- One ingredient of PantryShelf::items() to tap: a crate of the market stall, or on phones a small card in the form (.stall and .stock-picks in home.css) --}}
<button type="button" @class(['stock-item', 'is-missing' => !$item['owned']]) data-name="{{ $item['name'] }}" title="{{ $item['name'] }}" @click="toggle(@js($item['name']))"
        aria-pressed="false" :aria-pressed="has(@js($item['name'])) ? 'true' : 'false'">
    <span class="stock-art"><x-dynamic-component :component="'food.' . $item['art']" /></span>
    <span class="stall-crate">
        <span class="stock-tag">
            <span class="stock-name">{{ $item['name'] }}</span>
            @if($item['note'])<span class="stock-note {{ $item['soon'] ? 'is-soon' : '' }}" @if(!$item['owned']) x-text="has(@js($item['name'])) ? 'perlu dibeli' : 'belum punya'" @endif>{{ $item['note'] }}</span>@endif
        </span>
    </span>
</button>
