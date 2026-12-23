{{-- Preferences as a kitchen: the tools stand on two shelves, the diets are magnets below.
     Opened with $store.app.showPrefsModal. Behaviour: resources/js/kitchen-setup.js, styles: resources/css/windows.css --}}
@php
    use App\Support\KitchenSetup;

    $user = auth()->user();
    $tools = KitchenSetup::tools($user->available_tools);
    $diets = $user->dietary_preferences ?? ['Halal'];
    $signs = ['low' => 'M7 12H17', 'high' => 'M7 12H17M12 7V17', 'none' => 'M7 17L17 7'];
@endphp
<dialog class="kitchen window setup" x-data="kitchenSetup(@js(['tools' => $tools, 'diets' => array_values($diets), 'says' => array_map(fn (array $tool) => $tool['says'], KitchenSetup::TOOLS)]))"
        x-effect="show($store.app.showPrefsModal)" @close="closed()" @click.self="$el.close()" aria-labelledby="setup-title">
    <form method="POST" action="{{ route('preferences.update') }}">
        @csrf
        <div class="setup-wall">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="setup-title" class="font-display text-[clamp(30px,4vw,40px)]/[1.05] text-cream">Alat di dapurmu</h2>
                    <p class="mt-1.5 text-[17px]/[1.45] text-[#e4eefc]">Ketuk yang kamu punya. Resepmu akan menyesuaikan.</p>
                </div>
                <button type="button" class="window-close" @click="$root.close()" aria-label="Tutup"><x-icon d="M5 5l14 14M19 5L5 19" :width="2.4" class="size-5!" /></button>
            </div>
            <div class="setup-tools">
                @foreach(KitchenSetup::TOOLS as $name => $tool)
                    <label class="setup-tool">
                        <input type="checkbox" name="available_tools[]" value="{{ $name }}" x-model="tools" @checked(in_array($name, $tools, true))>
                        <span class="setup-art is-{{ \Illuminate\Support\Str::afterLast($tool['art'], '.') }}"><x-dynamic-component :component="$tool['art']" /></span>
                        <span class="setup-lip"><span class="setup-tag">{{ $tool['label'] }}</span></span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="setup-door" id="setup-diets">
            <h2 class="font-display text-[27px]/[1.1]">Pola makanmu</h2>
            <p class="mt-1 text-base text-[var(--soft)]">Pilih yang perlu dijaga. Berlaku untuk semua resep dan menu mingguan.</p>
            <div class="setup-magnets">
                @foreach(KitchenSetup::DIETS as $name => $diet)
                    <label class="setup-diet">
                        <input type="checkbox" name="dietary_preferences[]" value="{{ $name }}" x-model="diets" @checked(in_array($name, $diets, true))>
                        <span class="setup-magnet" data-sign="{{ $diet['sign'] }}">
                            <span><x-dynamic-component :component="$diet['art']" /></span>
                            @if($diet['sign'])<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" aria-hidden="true"><path d="{{ $signs[$diet['sign']] }}"/></svg>@endif
                        </span>
                        {{ \Illuminate\Support\Str::ucfirst(\Illuminate\Support\Str::lower($name)) }}
                    </label>
                @endforeach
            </div>
            <div class="setup-foot">
                <p aria-live="polite" x-text="says"></p>
                <button type="submit" class="btn-sun h-[52px] rounded-lg! px-8!">Simpan</button>
            </div>
        </div>
    </form>
</dialog>
