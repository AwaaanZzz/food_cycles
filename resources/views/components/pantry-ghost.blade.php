@props(['name'])

{{-- An empty place on a shelf, with a suggestion for it. Opens the form with the name filled in. --}}
<button type="button" popovertarget="tambah" @click="name = '{{ $name }}'" class="rack-item is-ghost" aria-label="Tambah {{ $name }}">
    <span class="rack-art"><span><x-dynamic-component :component="'food.' . \App\Support\FoodArt::for($name)" /></span></span>
    <span class="rack-tag"><span class="rack-name">+ {{ $name }}</span></span>
</button>
