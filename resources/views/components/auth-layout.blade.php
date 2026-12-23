@props([
    'title',
    'subtitle' => null,
    'wide' => false,
    'headline' => 'Mau masak apa hari ini?',
    'lead' => 'Stok dapur, menu mingguan, dan resep yang kamu simpan masih ada di sini.',
])

{{-- Shared shell for login / register / password / verification pages: the form is a card standing on a fridge shelf.
     Password fields (see <x-auth-field secret>) use `show`; the mascot ducks while one is being typed.
     Logged-in users (email verification) keep the normal app header, so the page only makes room for the glass one for guests. --}}
<div class="flex min-h-full flex-col bg-ice text-[17px]/[1.6] text-ink dark:bg-night-ice dark:text-slate-50 @guest min-h-screen @endguest"
     x-data="{ show: false, typing: false }"
     @focusin="typing = $event.target.matches('[data-secret]')" @focusout="typing = false">

    <div data-ground="dark" class="flex flex-1 flex-col overflow-hidden bg-brand-700 text-white">
        <div class="guest-wrap grid flex-1 justify-center gap-18 pt-[184px] sm:pt-48 @auth !pt-32 @endauth {{ $wide ? 'grid-cols-[minmax(0,500px)] lg:grid-cols-[minmax(0,1fr)_minmax(0,500px)]' : 'grid-cols-[minmax(0,460px)] lg:grid-cols-[minmax(0,1fr)_minmax(0,460px)]' }}">

            <!-- Headline and shelves (desktop) -->
            <aside class="hidden flex-col justify-between gap-11 lg:flex">
                <div>
                    <p class="font-display text-[clamp(52px,6.4vw,92px)]/[0.98] text-balance text-cream">{{ $headline }}</p>
                    <p class="mt-5 max-w-[30em] text-[19px]/[1.6] text-[#e4eefc]">{{ $lead }}</p>
                </div>
                @foreach($wide ? [['tomat', 'tahu', 'sawi', 'wortel'], ['nasi', 'telur', 'tempe', 'cabai']] : [['nasi', 'telur', 'tempe', 'cabai']] as $shelf)
                    <div class="grid grid-cols-4 items-end gap-7 {{ $loop->last ? '' : 'shelf-behind' }}" aria-hidden="true">
                        @foreach($shelf as $food)
                            <x-dynamic-component :component="'food.' . $food" class="max-w-[132px]" />
                        @endforeach
                    </div>
                @endforeach
            </aside>

            <!-- Form card -->
            <section class="relative isolate z-[1] w-full self-end">
                <img src="{{ asset('images/mascot.png') }}" alt="" class="mascot-peek" :class="typing && !show && 'is-hiding'">
                <div data-ground="theme" class="relative z-[1] rounded-t-md bg-white px-[22px] pt-10 pb-6 text-ink sm:px-9 sm:pt-[42px] dark:bg-[#13274b] dark:text-slate-50">
                    <h1 class="font-display text-[38px]/[1.05] text-balance">{{ $title }}</h1>
                    @if($subtitle)<p class="mt-2.5 text-base text-ink-soft dark:text-[#b4c5de]">{{ $subtitle }}</p>@endif

                    @guest<x-flash />@endguest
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
    @guest
        <footer data-ground="theme" class="guest-wrap pt-[18px] pb-5 text-[15px]/normal text-ink-soft dark:text-[#b4c5de]">
            &copy; {{ date('Y') }} FoodCycle. Estimasi harga dan gizi dihitung oleh AI.
        </footer>
    @endguest
</div>
