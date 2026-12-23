{{-- Footer of the redesigned pages after login (inside .kitchen) --}}
<footer {{ $attributes->merge(['class' => 'border-t border-[var(--dash)]']) }}>
    <div class="guest-wrap flex flex-wrap justify-between gap-x-8 gap-y-1.5 py-[22px] text-[15px] text-[var(--soft)]">
        <span>Masak cerdas, tanpa sisa.</span>
        <span>&copy; {{ date('Y') }} FoodCycle. Estimasi harga dan gizi dihitung oleh AI.</span>
    </div>
</footer>
