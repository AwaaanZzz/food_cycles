@props([
    'title',
    'subtitle' => null,
    'wide' => false,
    'headline' => 'Mau masak apa hari ini?',
    'lead' => 'Stok dapur, menu mingguan, dan resep yang kamu simpan masih ada di sini.',
    'photo' => 'masakan', // what is on the table: "masakan" (dishes) or "bahan" (vegetables and eggs, for signing up)
])

{{-- Shared shell for login / register / password / verification pages: a table in the morning light, and the form on it like a sheet of paper.
     The photos have no background (public/images/meja, Unsplash License). Styles: resources/css/guest.css.
     Password fields (see <x-auth-field secret>) use `show`. --}}
<div data-ground="busy" class="auth-page {{ $wide ? 'is-wide' : '' }} {{ auth()->check() ? '-mb-24 nav:mb-0' : '' }}" x-data="{ show: false }">
    <div class="auth-table is-{{ $photo }}" style="--light: url('{{ asset('images/meja/cahaya.webp') }}')">
        <div aria-hidden="true">
            <div class="auth-light"></div>
            <img src="{{ asset('images/meja/taplak.webp') }}" alt="" class="auth-cloth">
            @if($photo === 'bahan')
                <img src="{{ asset('images/meja/bahan.webp') }}" alt="" class="auth-food" fetchpriority="high">
                <img src="{{ asset('images/meja/telur.webp') }}" alt="" class="auth-side" loading="lazy">
            @else
                <img src="{{ asset('images/meja/masakan.webp') }}" srcset="{{ asset('images/meja/masakan-hp.webp') }} 1380w, {{ asset('images/meja/masakan.webp') }} 2360w"
                     sizes="(min-width: 64rem) calc(59vw + 333px), (min-width: 40rem) 1113px, 690px" alt="" class="auth-food" fetchpriority="high">
                <img src="{{ asset('images/meja/mi-goreng.webp') }}" alt="" class="auth-side" loading="lazy">
            @endif
            <div class="auth-light is-over"></div>
        </div>

        <div class="guest-wrap auth-grid">
            <!-- Headline (wide screens) -->
            <aside class="auth-say">
                <p>{{ $headline }}</p>
                <p>{{ $lead }}</p>
            </aside>

            <!-- Form -->
            <section class="auth-card">
                <h1>{{ $title }}</h1>
                @if($subtitle)<p class="mt-2.5 text-base text-ink-soft dark:text-[#b4c5de]">{{ $subtitle }}</p>@endif

                <x-flash />
                @if(session('status'))
                    <div class="mt-4 rounded-lg bg-[#d8f3c8] px-4 py-3 text-base font-medium text-ink" role="status">{{ session('status') }}</div>
                @endif

                <div class="mt-4 {{ isset($footer) ? '' : 'mb-5' }}">{{ $slot }}</div>

                @isset($footer)
                    <p class="text-center text-base/[44px]">{{ $footer }}</p>
                @endisset
            </section>
        </div>
    </div>

    {{-- Signed in (verification) small screens have the navigation at the bottom: the footer runs on underneath it --}}
    <footer class="bg-brand-700 text-white {{ auth()->check() ? 'pb-24 nav:pb-0' : '' }}">
        <div class="guest-wrap py-3 text-[14.5px]/[1.6]">&copy; {{ date('Y') }} FoodCycle. Estimasi harga dan gizi dihitung oleh AI. Foto dari Unsplash.</div>
    </footer>
</div>
