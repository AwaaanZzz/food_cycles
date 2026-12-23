@props(['items', 'picked', 'missing'])

{{-- Cupboard for dry food, behind a roller shutter that goes up after the fridge has opened --}}
<div class="cupboard" :data-open="cupboard">
    <div class="cupboard-inside">
        <div :inert="!cupboard" class="rack">
            <h2 class="sr-only">Lemari</h2>
            <div class="rack-row">
                @foreach($items as $item)<x-pantry-item :item="$item" :picked="$picked->contains($item)" />@endforeach
                @foreach($missing as $name)<x-pantry-ghost :name="$name" />@endforeach
            </div>
        </div>
        <button type="button" class="cupboard-shutter" @click="cupboard = !cupboard" aria-expanded="false" :aria-expanded="cupboard ? 'true' : 'false'" aria-label="Buka lemari" :aria-label="cupboard ? 'Tutup lemari' : 'Buka lemari'">
            <span class="cupboard-hint">Lemari{{ $items->isNotEmpty() ? ', isi ' . $items->count() . ' bahan' : '' }}</span>
        </button>
    </div>
</div>
