@props(['shelves', 'soon', 'picked'])

{{-- The fridge. Its door swings open by itself when the page opens (resources/js/pantry-racks.js); without JavaScript there is no door. --}}
<div class="fridge" :data-open="fridge">
    <div class="fridge-body">
        <div class="fridge-inside" :inert="!fridge">
            <span class="fridge-lamp" aria-hidden="true"></span>
            <h2 class="sr-only">Kulkas</h2>
            @foreach($shelves as $shelf)
                <section class="rack">
                    @if($shelf['title'])<h3 class="rack-title">{{ $shelf['title'] }}</h3>@endif
                    <div class="rack-row">
                        @foreach($shelf['items'] as $item)<x-pantry-item :item="$item" :picked="$picked->contains($item)" />@endforeach
                    </div>
                </section>
            @endforeach
            @if($shelves->isEmpty())
                <div class="rack">
                    <div class="rack-row">
                        @foreach(['Telur', 'Ayam', 'Sawi', 'Tahu'] as $name)<x-pantry-ghost :name="$name" />@endforeach
                    </div>
                </div>
                <div class="fridge-none">
                    <p class="font-display text-[28px]/[1.1]">Masih kosong</p>
                    <p class="mt-1 text-base text-ink-soft">Ketuk yang baru kamu beli.</p>
                </div>
            @endif
            <div class="fridge-spare" aria-hidden="true"></div>
        </div>
        <div class="fridge-doorway">
            <button type="button" class="fridge-door" @click="fridge = !fridge" aria-expanded="false" :aria-expanded="fridge ? 'true' : 'false'" aria-label="Buka kulkas" :aria-label="fridge ? 'Tutup kulkas' : 'Buka kulkas'">
                <span class="fridge-front">
                    <img src="{{ asset('images/brand-text.png') }}" alt="" class="fridge-brand">
                    <span class="fridge-memo">
                        <b>{{ $soon->isNotEmpty() ? 'Masak dulu' : ($shelves->isEmpty() ? 'Masih kosong' : 'Aman') }}</b>
                        {{ $soon->isNotEmpty() ? \Illuminate\Support\Str::ucfirst(\App\Support\PantryShelf::phrase($soon->unique('name_key')->pluck('name'))) . ' hampir habis masanya.' : ($shelves->isEmpty() ? 'Waktunya belanja.' : 'Belum ada bahan yang mendesak.') }}
                    </span>
                    <span class="fridge-grip"></span>
                    <span class="fridge-hint">Ketuk untuk membuka</span>
                </span>
                <span class="fridge-back"></span>
            </button>
        </div>
    </div>
</div>
