<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50 dark:bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">

    <!-- Anti-FOUC Dark Mode Immediate Initializer -->
    <script>
        (function() {
            try {
                const storedTheme = localStorage.getItem('theme');
                const isSystemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                const shouldBeDark = storedTheme === 'dark' || (storedTheme !== 'light' && isSystemDark);
                if (shouldBeDark) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
                const meta = document.querySelector('meta[name="color-scheme"]');
                if (meta) {
                    meta.content = (storedTheme === 'dark' || storedTheme === 'light') ? storedTheme : 'light dark';
                }
            } catch (e) {}
        })();
    </script>

    <title>@yield('title', 'FoodCycle')</title>

    <!-- SEO & social preview (WhatsApp, Facebook, X, Telegram) -->
    @php
        $metaTitle = trim($__env->yieldContent('meta_title')) ?: trim($__env->yieldContent('title', 'FoodCycle AI'));
        $metaDesc = trim($__env->yieldContent('meta_description')) ?: 'FoodCycle AI: asisten memasak cerdas. Ubah bahan sisa di dapur, anggaran belanja, atau foto makanan menjadi resep lezat, hemat, dan tanpa sisa.';
        $metaImage = trim($__env->yieldContent('meta_image')) ?: asset('images/brand-full.jpg');
    @endphp
    <meta name="description" content="{{ $metaDesc }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="FoodCycle AI">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:image" content="{{ $metaImage }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="id_ID">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDesc }}">
    <meta name="twitter:image" content="{{ $metaImage }}">
    <meta name="theme-color" content="#0B50B5">
    @stack('head')

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/mascot.png') }}">

    <!-- Google Fonts: Plus Jakarta Sans (text), Lilita One (headings after login), Patrick Hand (the note on the landing page) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lilita+One&family=Patrick+Hand&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Styles & Scripts via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Font is set once via --font-sans in resources/css/app.css */
        [x-cloak] { display: none !important; }
    </style>
</head>
{{-- @section('shell', ...) says how much this layout draws around the page:
     'app' (default) = header, messages and footer
     'bleed'         = header only; the page runs under the glass header and brings its own messages and footer
     'guest'         = nothing; the page also brings its own header (guest_header) --}}
@php $shell = trim($__env->yieldContent('shell')) ?: 'app'; @endphp
<body class="flex min-h-full flex-col antialiased selection:bg-brand-100 selection:text-brand-900 dark:selection:bg-brand-900 dark:selection:text-brand-100
        {{ $shell === 'bleed' ? 'bg-ice text-ink dark:bg-night-ice dark:text-slate-50' : 'bg-slate-50 text-slate-800 dark:bg-slate-950 dark:text-slate-100' }}
        {{ $shell !== 'guest' && auth()->check() ? 'pb-24 nav:pb-0' : '' }}"
      x-data
      @keydown.escape.window="if (window.Alpine && window.Alpine.store('app')) { $store.app.showPrefsModal = false; $store.app.openDemo = false; }">

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] btn btn-primary btn-sm">Lewati ke konten</a>

    @if($shell === 'guest')
        @yield('guest_header')
    @else
        <x-app-header :tone="$shell === 'bleed' ? 'dark' : 'theme'" />
    @endif

    @if($shell === 'app')
    <div data-ground="theme" class="flex-1 pt-[78px]">
        <!-- Notifications -->
        <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
            @auth
            @if(!auth()->user()->hasVerifiedEmail() && !request()->routeIs('verification.*'))
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-200 dark:bg-amber-950/40 dark:text-amber-200 dark:ring-amber-900">
                <span>Email Anda belum diverifikasi. Verifikasi agar akun bisa dipulihkan jika lupa kata sandi.</span>
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="font-semibold underline underline-offset-2 hover:no-underline cursor-pointer">Kirim tautan verifikasi</button>
                </form>
            </div>
            @endif
            @endauth

            <x-flash />
        </div>

        <main id="main">
            @yield('content')
        </main>
    </div>

    <footer class="mt-16 border-t border-slate-200/80 dark:border-slate-800">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-8 text-sm text-slate-500 sm:flex-row sm:px-6 lg:px-8 dark:text-slate-400">
            <div class="flex items-center gap-3">
                <x-brand size="sm" />
                <span class="hidden sm:inline text-slate-300 dark:text-slate-700">·</span>
                <span class="hidden sm:inline">Masak cerdas, tanpa sisa.</span>
            </div>
            <p>&copy; {{ date('Y') }} FoodCycle. Estimasi harga & gizi dihitung oleh AI.</p>
        </div>
    </footer>
    @else
    <main id="main" class="flex-1">
        @yield('content')
    </main>
    @endif

    @auth
        <x-guide-book />
        <x-kitchen-setup />
    @endauth

    @stack('scripts')
</body>
</html>
