@props(['rack', 'picked'])

<section class="rack">
    <div class="rack-head">
        <h2 class="font-display text-[28px]/[1.1]">{{ $rack['title'] }}</h2>
        @if($rack['note'])<p class="rack-note">{{ $rack['note'] }}</p>@endif
    </div>
    <div class="rack-row">
        @foreach($rack['items'] as $item)<x-pantry-item :item="$item" :picked="in_array($item->id, $picked, true)" />@endforeach
    </div>
</section>
