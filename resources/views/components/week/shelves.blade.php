{{-- Seven empty places with the shapes of dishes. While a menu is being made they fill one by one (`filling` in week-menu.js). --}}
@php
    $dishes = [
        ['wajan', ['sawi', 'tempe']], ['panci', ['ayam', 'wortel', 'kentang']], ['piring', ['telur', 'cabai', 'tomat']], ['wajan', ['tahu', 'cabai']],
        ['mangkuk', ['nasi', 'telur', 'ayam']], ['panci', ['ikan', 'tomat']], ['mangkuk', ['nasi', 'sawi', 'tahu']],
    ];
    $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
@endphp
@foreach([[0, 1, 2, 3], [4, 5, 6]] as $row)
    <div class="stock-row">
        @foreach($row as $i)
            @php $dish = ['vessel' => $dishes[$i][0], 'foods' => $dishes[$i][1]]; @endphp
            <div class="stock-item is-empty">
                <span class="stock-art">
                    <span class="week-ghost" x-show="filling <= {{ $i }}"><x-dish-art :dish="$dish" /></span>
                    <span class="week-drop" x-show="filling > {{ $i }}" x-cloak><x-dish-art :dish="$dish" /></span>
                </span>
                <span class="stock-lip" data-ground="theme"><span class="stock-tag"><span>{{ $days[$i] }}</span></span></span>
            </div>
        @endforeach
        @if($loop->last)
            <div class="stock-item is-empty">
                <span class="stock-art"><span class="week-bag is-ghost"><x-kitchen.bag /></span></span>
                <span class="stock-lip" data-ground="theme"><span class="stock-tag"><span>Belanja</span></span></span>
            </div>
        @endif
    </div>
@endforeach
