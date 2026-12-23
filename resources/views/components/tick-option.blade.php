@props(['type' => 'checkbox', 'name', 'value', 'checked' => false])

{{-- Checkbox or radio button drawn as a box with a tick (styles: .cook-option in home.css) --}}
<label class="cook-option">
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes }}>
    <span>{{ $slot }}</span>
    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8.5 6.5 12 13 4.5"/></svg>
</label>
