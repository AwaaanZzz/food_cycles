@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'secret' => false, // password field: follows `show` from auth-layout, and the mascot hides while it is focused
    'reveal' => false, // show the "Tampilkan" button inside the field
])

<div>
    <div class="flex items-baseline justify-between gap-3">
        <label for="{{ $name }}" class="guest-label">{{ $label }}</label>
        {{ $aside ?? '' }}
    </div>
    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $secret ? 'password' : $type }}" value="{{ $value }}"
               @if($secret) data-secret :type="show ? 'text' : 'password'" @endif
               @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
               {{ $attributes->class(['guest-input', 'pr-31' => $reveal]) }}>
        @if($reveal)
            <button type="button" @click="show = !show" class="guest-link absolute inset-y-0 right-0 px-3.5 text-[15px] text-ink-soft hover:no-underline dark:text-[#b4c5de] cursor-pointer"
                    :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" x-text="show ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</button>
        @endif
    </div>
    @error($name) <p id="{{ $name }}-error" class="guest-error">{{ $message }}</p> @enderror
</div>
