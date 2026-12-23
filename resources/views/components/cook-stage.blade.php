{{-- The pot on the fire that ingredients jump into (resources/js/cooking.js). The drawings wait in the template. --}}
<div class="cook-stage" aria-hidden="true">
    <div class="cook-pan">
        <span class="cook-steam"><x-drawing viewBox="0 0 74 44" stroke="5"><g stroke="#7FA6D6"><path d="M12 40c-9-10 8-16 0-30M37 36c-9-10 8-18 0-32M62 40c-9-10 8-16 0-30"/></g></x-drawing></span>
        <div class="cook-foods"></div>
        <span class="cook-splash"><x-drawing viewBox="0 0 150 44" stroke="3"><path d="M22 40c-8-3-9-10-5-17 5 5 9 10 5 17zM50 24c-6-5-5-11 1-16 3 6 5 11-1 16zM100 24c-6-5-4-10-1-16 6 5 7 11 1 16zM128 40c-4-7 0-12 5-17 4 7 3 14-5 17z" fill="#8FBEF2"/></x-drawing></span>
        <x-dish.panci class="cook-pot relative" />
    </div>
    <x-kitchen.hob />
    <div class="cook-air"></div>
    <template>
        @foreach(\App\Support\FoodArt::arts() as $art)
            <span data-art="{{ $art }}"><x-dynamic-component :component="$art === 'nasi' ? 'dish.nasi' : 'food.' . $art" /></span>
        @endforeach
    </template>
</div>
