@props(['tone' => 'theme'])

{{-- Header of every page except the guest pages: glass bar on top, glass dock at the bottom of small screens --}}
@php
    // [route name or pattern (".*" = whole section), label, icon path]
    $links = [
        ['dashboard', 'Beranda', 'M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'],
        ['community.*', 'Komunitas', 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20a6.5 6.5 0 0 1 13 0M16 4.3a3.5 3.5 0 0 1 0 6.4M18 14.2a6.5 6.5 0 0 1 3.5 5.8'],
        ['recipes.index', 'Riwayat', 'M12 7v5l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z'],
        ['recipes.saved', 'Tersimpan', 'M5 5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16l-7-3.5L5 21V5z'],
        ['pantry.*', 'Stok dapur', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['meal-plans.*', 'Menu mingguan', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2z'],
    ];
    $url = fn (string $route) => route(str_replace('.*', '.index', $route));
    $user = auth()->user();
    $guide = 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z';
    $sliders = 'M4 7h10M18 7h2M4 17h2M10 17h10M16 4.8v4.4M8 14.8v4.4';
    $person = 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7z';
    $exit = 'M17 16l4-4m0 0l-4-4m4 4H9m4 4v1a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1';
@endphp

@guest
    <x-glass-header :sticky="true" :mascot="true" :tone="$tone">
        <a href="{{ route('login') }}" class="guest-link inline-flex min-h-11 items-center px-3.5 text-base">Masuk</a>
        <a href="{{ route('register') }}" class="glass-cta hidden sm:inline-flex">Daftar gratis</a>
    </x-glass-header>
@else
    <x-glass-header :sticky="true" :mascot="true" :tone="$tone" :home="route('dashboard')">
        <x-slot:nav>
            @foreach($links as [$route, $label])
                <a href="{{ $url($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </x-slot:nav>

        <div class="flex items-center gap-1 max-nav:hidden">
            <button type="button" class="glass-button" @click="$store.app.openDemo = true" title="Panduan" aria-label="Buka panduan penggunaan"><x-icon :d="$guide" /></button>
            <button type="button" class="glass-button" @click="$store.app.showPrefsModal = true" title="Preferensi dapur dan diet" aria-label="Preferensi dapur dan diet"><x-icon :d="$sliders" /></button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="glass-button" title="Keluar" aria-label="Keluar dari akun"><x-icon :d="$exit" /></button>
            </form>
            <a href="{{ route('profile') }}" class="glass-me" title="Profil" aria-label="Profil {{ $user->name }}" @if(request()->routeIs('profile')) aria-current="page" @endif>{{ mb_substr($user->name, 0, 1) }}</a>
        </div>

        <x-slot:menu>
            @foreach($links as [$route, $label, $icon])
                <a href="{{ $url($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif><x-icon :d="$icon" />{{ $label }}</a>
            @endforeach
            <div class="my-2 border-t-2 border-dashed border-[#b9cbe0] dark:border-[#3a5482]"></div>
            <button type="button" @click="$store.app.showPrefsModal = true"><x-icon :d="$sliders" />Preferensi dapur dan diet</button>
            <button type="button" @click="$store.app.openDemo = true"><x-icon :d="$guide" />Panduan</button>
            <a href="{{ route('profile') }}" @if(request()->routeIs('profile')) aria-current="page" @endif><x-icon :d="$person" />Profil</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><x-icon :d="$exit" />Keluar</button>
            </form>
        </x-slot:menu>
    </x-glass-header>

    <nav class="glass-dock" aria-label="Navigasi bawah">
        @foreach([$links[0], $links[2], null, ['pantry.*', 'Stok', $links[4][2]], ['profile', 'Profil', $person]] as $link)
            @if($link)
                <a href="{{ $url($link[0]) }}" @if(request()->routeIs($link[0])) aria-current="page" @endif><x-icon :d="$link[2]" />{{ $link[1] }}</a>
            @else
                <a href="{{ route('dashboard') }}#ai-workspace" class="glass-dock-add" aria-label="Buat resep baru"><x-icon d="M12 5v14M5 12h14" :width="2.6" /></a>
            @endif
        @endforeach
    </nav>
@endguest
