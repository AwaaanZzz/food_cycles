{{-- Number of portions, shared by the recipe forms through `servings` in recipe-forms.js --}}
<div role="group" aria-label="Porsi">
    <span class="cook-label" aria-hidden="true">Porsi</span>
    <div class="mt-[7px] flex items-center gap-1.5">
        <button type="button" class="cook-step" @click="servings = Math.max(1, servings - 1)" aria-label="Kurangi porsi">−</button>
        <span class="min-w-11 text-center text-xl font-bold" x-text="servings" aria-live="polite">2</span>
        <button type="button" class="cook-step" @click="servings = Math.min(10, servings + 1)" aria-label="Tambah porsi">+</button>
    </div>
    <input type="hidden" name="servings" value="2 porsi" :value="servings + ' porsi'">
</div>
