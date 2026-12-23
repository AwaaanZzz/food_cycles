@props(['item', 'picked'])

{{-- An ingredient on a rack of "Stok dapur". The whole item is a checkbox that puts it in the pot;
     its date opens a small form, which also works without JavaScript. --}}
<div class="rack-item" @if($item->isExpired()) data-expired @endif>
    <input type="checkbox" name="ids[]" value="{{ $item->id }}" form="pantry-used" x-model.number="picked" @checked($picked) class="rack-check"
           aria-label="{{ $item->name }}{{ $item->quantity ? ', ' . $item->quantity : '' }}">
    <div class="rack-art"><span><x-dynamic-component :component="'food.' . \App\Support\FoodArt::for($item->name)" /></span></div>
    <div class="rack-tag">
        <span class="rack-name" title="{{ $item->name }}">{{ $item->name }}</span>
        @if($item->quantity)<span class="rack-amount">{{ $item->quantity }}</span>@endif
        <details x-data class="rack-date" name="pantry-date" @toggle="$el.open && $refs.form.scrollIntoView({ block: 'nearest', behavior: 'smooth' })" @click.outside="$el.open = false" @keydown.escape="$el.open = false; $el.firstElementChild.focus()">
            <summary @class(['is-set' => $item->expires_at, 'is-soon' => $item->isSoon() || $item->isExpired()]) title="{{ $item->expires_at?->translatedFormat('j F Y') ?? '' }}">{{ $item->expires_at ? $item->expiry_short : 'Beri tanggal' }}<span class="sr-only">{{ $item->expires_at ? ', ubah tanggal ' : ' untuk ' }}{{ $item->name }}</span></summary>
            <div class="rack-pop" x-ref="form">
                <p class="mb-2.5 text-[15px]/[1.3] font-bold break-words">{{ \Illuminate\Support\Str::ucfirst($item->name) }} tahan sampai kapan?</p>
                <form method="POST" action="{{ route('pantry.update', $item->id) }}" data-stay class="grid grid-cols-2 gap-1.5">
                    @csrf @method('PATCH')
                    @foreach(['Besok' => 1, '3 hari' => 3, '1 minggu' => 7, '1 bulan' => 30] as $label => $days)<button type="submit" name="expires_at" value="{{ today()->addDays($days)->toDateString() }}" class="home-pill justify-center">{{ $label }}</button>@endforeach
                </form>
                <form method="POST" action="{{ route('pantry.update', $item->id) }}" data-stay class="mt-2.5 flex gap-1.5">
                    @csrf @method('PATCH')
                    <input type="date" name="expires_at" required value="{{ $item->expires_at?->toDateString() }}" class="cook-input mt-0! min-w-0 flex-1 px-2.5!" aria-label="Pilih tanggal lain">
                    <button type="submit" class="pantry-save px-3.5!">Simpan</button>
                </form>
                @if($item->expires_at)
                    <form method="POST" action="{{ route('pantry.update', $item->id) }}" data-stay>
                        @csrf @method('PATCH')
                        <button type="submit" name="expires_at" value="" class="kitchen-link min-h-10">Hapus tanggalnya</button>
                    </form>
                @endif
            </div>
        </details>
    </div>
</div>
