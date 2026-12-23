@props(['page'])

{{-- Left-hand page of the guide: a printed picture made of the drawings used on the pages themselves.
     Pictures with more than two rows leave some out on phones (.is-extra). --}}
@php
    $food = fn (string $art, string $name, string $note, bool $soon = false) => compact('art', 'name', 'note', 'soon');
    $stock = [$food('sawi', 'Sawi', 'besok', true), $food('telur', 'Telur', '9 hari lagi'), $food('tomat', 'Tomat', '5 hari lagi'), $food('ikan', 'Ikan', '2 hari lagi', true), $food('wortel', 'Wortel', '12 hari lagi'),
        $food('tahu', 'Tahu', '4 hari lagi'), $food('ayam', 'Ayam', '3 hari lagi', true), $food('kentang', 'Kentang', '21 hari lagi'), $food('daging', 'Daging', '30 hari lagi')];
    $week = ['Senin' => ['wajan', 'sawi', 'tempe'], 'Selasa' => ['panci', 'ayam', 'kentang'], 'Rabu' => ['piring', 'telur', 'tomat'], 'Kamis' => ['wajan', 'tahu', 'cabai'],
        'Jumat' => ['mangkuk', 'nasi', 'telur'], 'Sabtu' => ['panci', 'ikan', 'tomat'], 'Minggu' => ['piring', 'ayam', 'wortel']];
@endphp
<div class="book-picture is-{{ ['stock', 'ways', 'steps', 'days'][$page] }}">
    @switch($page)
        @case(0)
            @foreach($stock as $item)
                <span @class(['is-extra' => $loop->index > 5])><i><x-dynamic-component :component="'food.' . $item['art']" /></i><b>{{ $item['name'] }}<small @class(['is-soon' => $item['soon']])>{{ $item['note'] }}</small></b></span>
            @endforeach
            @break
        @case(1)
            <span><i><x-dish-art :dish="['vessel' => 'panci', 'foods' => ['telur', 'sawi', 'tomat']]" /></i><b>Dari bahan</b></span>
            <span><i class="receipt"><s></s><s></s><s></s><em>25.000</em></i><b>Dari anggaran</b></span>
            <span><i><x-food.phone-photo /></i><b>Dari foto</b></span>
            @break
        @case(2)
            <ol>@foreach(['Kocok telurnya', 'Tumis bumbunya', 'Masukkan nasinya'] as $i => $step)<li @class(['is-done' => $i < 2])>{{ $step }}</li>@endforeach</ol>
            <span><i><x-dish-art :dish="['vessel' => 'mangkuk', 'foods' => ['nasi', 'telur', 'ayam']]" /></i><b></b></span>
            @break
        @case(3)
            @foreach($week as $day => $dish)<span><i><x-dish-art :dish="['vessel' => $dish[0], 'foods' => array_slice($dish, 1)]" /></i><b>{{ $day }}</b></span>@endforeach
            <span><i class="is-bag"><x-kitchen.bag /></i><b>Belanja</b></span>
            <span class="is-extra"><i class="is-book"><x-kitchen.book /></i><b>Resep</b></span>
            @break
    @endswitch
</div>
