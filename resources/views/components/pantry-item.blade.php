@props(['item', 'picked'])

{{-- An ingredient on a shelf of "Stok dapur". The whole item is a checkbox that puts it in the pot;
     its date opens a small form (a popover, so it also works without JavaScript). --}}
@php $name = \Illuminate\Support\Str::ucfirst($item->name); @endphp
<div class="rack-item" @if($item->isExpired()) data-expired @endif>
    <input type="checkbox" name="ids[]" value="{{ $item->id }}" form="pantry-used" x-model.number="picked" @checked($picked) class="rack-check"
           aria-label="{{ $name }}{{ $item->quantity ? ', ' . $item->quantity : '' }}">
    <div class="rack-art"><span><x-dynamic-component :component="'food.' . \App\Support\FoodArt::for($item->name)" /></span></div>
    <div class="rack-tag">
        <span class="rack-name" title="{{ $name }}">{{ $name }}</span>
        @if($item->quantity)<span class="rack-amount">{{ $item->quantity }}</span>@endif
        <button type="button" popovertarget="tanggal-{{ $item->id }}" @class(['rack-date', 'is-set' => $item->expires_at, 'is-soon' => $item->isSoon() || $item->isExpired()]) title="{{ $item->expires_at?->translatedFormat('j F Y') ?? '' }}"
                aria-label="{{ $item->expires_at ? $item->expiry_short . ', ubah tanggal ' : 'Beri tanggal untuk ' }}{{ $name }}">{{ $item->expires_at ? $item->expiry_short : 'Beri tanggal' }}</button>
    </div>

    <div popover id="tanggal-{{ $item->id }}" class="sheet is-small" @toggle="place($event)" aria-label="Tanggal {{ $name }}">
        <div class="flex items-end gap-3.5">
            <span class="w-[76px] shrink-0 md:hidden"><x-dynamic-component :component="'food.' . \App\Support\FoodArt::for($item->name)" /></span>
            <p class="sheet-title">{{ $name }} tahan sampai kapan?</p>
        </div>
        <form method="POST" action="{{ route('pantry.update', $item->id) }}" data-stay class="mt-4 grid grid-cols-2 gap-2 md:mt-3 md:gap-1.5">
            @csrf @method('PATCH')
            @foreach(['Besok' => 1, '3 hari' => 3, '1 minggu' => 7, '1 bulan' => 30] as $label => $days)<button type="submit" name="expires_at" value="{{ today()->addDays($days)->toDateString() }}" class="home-pill justify-center max-md:h-[52px] max-md:text-[17px]">{{ $label }}</button>@endforeach
        </form>
        <form method="POST" action="{{ route('pantry.update', $item->id) }}" data-stay class="mt-2 flex gap-2 md:gap-1.5">
            @csrf @method('PATCH')
            <input type="date" name="expires_at" required value="{{ $item->expires_at?->toDateString() }}" class="cook-input mt-0! min-w-0 flex-1 max-md:h-[52px] md:px-2.5!" aria-label="Pilih tanggal lain">
            <button type="submit" class="pantry-save px-5! max-md:h-[52px]! md:px-3.5!">Simpan</button>
        </form>
        @if($item->expires_at)
            <form method="POST" action="{{ route('pantry.update', $item->id) }}" data-stay class="mt-1">
                @csrf @method('PATCH')
                <button type="submit" name="expires_at" value="" class="kitchen-link min-h-11">Hapus tanggalnya</button>
            </form>
        @endif
    </div>
</div>
