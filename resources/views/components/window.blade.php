@props(['title', 'open' => false])

{{-- A plain window over the page, opened with document.getElementById(id).showModal(). $open = open at once (a form that came back with errors).
     Closed without sending: its form is as before. Styles: .me-window in resources/css/profile.css --}}
<dialog {{ $attributes->merge(['class' => 'kitchen window me-window']) }} aria-labelledby="{{ $attributes->get('id') }}-title" x-data
        @if($open) x-init="$el.showModal()" @endif @click.self="$el.close()" @close="$el.querySelector('form').reset()">
    <div class="me-window-head">
        <h2 id="{{ $attributes->get('id') }}-title">{{ $title }}</h2>
        <button type="button" class="me-do" @click="$root.close()">Tutup</button>
    </div>
    {{ $slot }}
</dialog>
