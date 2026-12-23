@props(['title' => 'Sedang diracik', 'titleText' => null])

{{-- What a card shows while the AI is working. The slot says what is being done; $titleText is an Alpine expression for a changing title. --}}
<div {{ $attributes->merge(['class' => 'cook-busy']) }} role="status" tabindex="-1">
    <x-cook-stage />
    <p class="mt-5 font-display text-[30px]/[1.1]" @if($titleText) x-text="{{ $titleText }}" @endif>{{ $title }}</p>
    <p class="mt-1.5 text-base text-[var(--soft)]">{{ $slot }}</p>
    <p class="cook-note" data-late="Agak lama dari biasanya. Tunggu saja, tidak perlu dimuat ulang.">Tombol lain dikunci sebentar supaya permintaanmu tidak terkirim dua kali.</p>
</div>
