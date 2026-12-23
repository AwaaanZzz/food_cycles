@props(['dish'])

{{-- A dish drawn in what it is cooked or served in. $dish comes from FoodArt::dish(). --}}
<span {{ $attributes->merge(['class' => 'dish is-' . $dish['vessel']]) }}>
    <span class="dish-foods">
        @foreach($dish['foods'] as $food)<span><x-dynamic-component :component="$food === 'nasi' ? 'dish.nasi' : 'food.' . $food" /></span>@endforeach
    </span>
    <span class="dish-vessel"><x-dynamic-component :component="'dish.' . $dish['vessel']" /></span>
</span>
