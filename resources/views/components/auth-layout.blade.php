@props([
    'title',
    'subtitle' => null,
    'wide' => false,
    'headline' => 'Mau masak apa hari ini?',
    'lead' => 'Stok dapur, menu mingguan, dan resep yang kamu simpan masih ada di sini.',
])

{{-- Shared shell for login / register / password / verification pages: a kitchen wall with the form on it.
     On wide screens the kitchen counter is beside the form: a window with breakfast things, or (slot: art) something of the page itself.
     Password fields (see <x-auth-field secret>) use `show`; the mascot ducks while one is being typed. --}}
<div class="flex min-h-screen flex-col bg-ice text-[17px]/[1.6] text-ink dark:bg-night-ice dark:text-slate-50"
     x-data="{ show: false, typing: false }"
     @focusin="typing = $event.target.matches('[data-secret]')" @focusout="typing = false">

    <div data-ground="dark" class="relative flex flex-1 flex-col overflow-hidden wall-clear text-white">
        <div class="guest-wrap relative grid flex-1 justify-center gap-18 pt-[160px] {{ $wide ? 'grid-cols-[minmax(0,500px)] lg:grid-cols-[minmax(0,1fr)_minmax(0,500px)]' : 'grid-cols-[minmax(0,460px)] lg:grid-cols-[minmax(0,1fr)_minmax(0,460px)]' }}">

            <!-- Headline and counter (desktop) -->
            <aside class="hidden flex-col justify-between gap-9 lg:-mt-10 lg:flex">
                <div>
                    <p class="font-display text-[clamp(44px,5.2vw,74px)]/[1] text-balance text-cream">{{ $headline }}</p>
                    <p class="mt-4 max-w-[27em] text-[19px]/[1.55] font-medium text-white">{{ $lead }}</p>
                </div>
                @isset($art)
                    {{ $art }}
                @else
                    <div class="auth-counter" aria-hidden="true">
                        <x-kitchen.window-sill />
                        @foreach(['nasi', 'telur', 'cabai'] as $food)
                            <span><x-dynamic-component :component="'food.' . $food" /></span>
                        @endforeach
                    </div>
                @endisset
            </aside>

            <!-- Form card -->
            <section class="relative isolate z-[1] mb-8 w-full self-center">
                <img src="{{ asset('images/mascot.png') }}" alt="" class="mascot-peek" :class="typing && !show && 'is-hiding'">
                <div data-ground="theme" class="auth-card">
                    <h1 class="font-display text-[38px]/[1.05] text-balance">{{ $title }}</h1>
                    @if($subtitle)<p class="mt-2.5 text-base text-ink-soft dark:text-[#b4c5de]">{{ $subtitle }}</p>@endif

                    <x-flash />
                    @if(session('status'))
                        <div class="mt-4 rounded-lg bg-[#d8f3c8] px-4 py-3 text-base font-medium text-ink" role="status">{{ session('status') }}</div>
                    @endif

                    <div class="mt-5">{{ $slot }}</div>

                    @isset($footer)
                        <p class="mt-3.5 text-center text-base/[44px]">{{ $footer }}</p>
                    @endisset
                </div>
            </section>
        </div>
    </div>

    <div class="shelf-board" data-ground="theme"></div>
    <footer data-ground="theme" class="guest-wrap pt-[18px] pb-5 text-[15px]/normal text-ink-soft dark:text-[#b4c5de]">
        &copy; {{ date('Y') }} FoodCycle. Estimasi harga dan gizi dihitung oleh AI.
    </footer>
</div>
