@props(['stock'])

{{-- Form for a new weekly menu; works with weekMenu() in resources/js/week-menu.js --}}
<form method="POST" action="{{ route('meal-plans.store') }}" {{ $attributes->merge(['class' => 'cook-form']) }} novalidate @submit="make($event)">
    @csrf
    <input type="hidden" name="budget" value="{{ (int) old('budget', 150000) }}" :value="budget">
    <div>
        <label class="cook-label" for="budget">Belanja seminggu</label>
        <div class="mt-1 flex items-baseline gap-2.5 border-b-2 border-dashed border-[var(--dash)]">
            <span class="font-display text-[34px]">Rp</span>
            <input type="text" id="budget" x-ref="budget" inputmode="numeric" autocomplete="off" aria-describedby="budget-error"
                   class="h-[76px] w-full min-w-0 bg-transparent font-display text-[58px] outline-none!" value="{{ number_format((int) old('budget', 150000), 0, ',', '.') }}" :value="budgetText" @input="budgetText = $el.value; $el.value = budgetText">
        </div>
        <p class="cook-error" id="budget-error" role="alert" x-show="problem" x-cloak x-text="problem"></p>
        @error('budget')<p class="cook-error" x-show="!problem">{{ $message }}</p>@enderror
        <div class="week-amounts">
            @foreach([100000, 150000, 250000, 400000] as $amount)
                <button type="button" class="home-pill" @click="budget = {{ $amount }}; problem = ''" :aria-pressed="budget === {{ $amount }} ? 'true' : 'false'">{{ $amount / 1000 }} ribu</button>
            @endforeach
        </div>
        <p class="mt-2.5 text-[15px]/[1.4] text-[var(--soft)]" x-show="budget >= 7000" x-text="'Sekitar Rp ' + rupiah(Math.round(budget / 7000) * 1000) + ' per hari.'"></p>
    </div>

    <div class="flex flex-wrap gap-x-[22px] gap-y-4">
        <x-servings-stepper />
        <fieldset class="week-meals">
            <legend class="cook-label">Untuk makan</legend>
            <div class="mt-[7px] flex flex-wrap gap-1.5">
                @foreach(['Makan malam saja' => 'Malam', 'Makan siang dan makan malam' => 'Siang dan malam', 'Sarapan, siang, dan malam' => 'Tiga kali'] as $value => $label)
                    <label class="week-choice"><input type="radio" name="meals" value="{{ $value }}" @checked(old('meals', 'Makan malam saja') === $value)>{{ $label }}</label>
                @endforeach
            </div>
        </fieldset>
    </div>

    @if($stock->isNotEmpty())
        <x-tick-option name="use_stock" value="1" :checked="!old('budget') || old('use_stock')">
            <span class="block py-2.5 leading-[1.35]">Pakai juga yang ada di dapur<span class="block text-sm font-normal text-[var(--soft)]">{{ \Illuminate\Support\Str::ucfirst(\App\Support\PantryShelf::phrase($stock, 4)) }}</span></span>
        </x-tick-option>
    @endif

    <div>
        <label class="cook-label" for="notes">Catatan <span class="font-normal text-[var(--soft)]">(boleh kosong)</span></label>
        <input type="text" class="cook-input" id="notes" name="notes" maxlength="300" value="{{ old('notes') }}" placeholder="Misalnya tidak pedas, ada anak kecil">
    </div>
    <button type="submit" class="btn-sun cook-submit">Susun menu seminggu</button>
</form>
