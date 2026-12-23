@extends('layouts.app')

@section('title', 'FoodCycle AI - Masak Cerdas dari Bahan Sisa, Anggaran & Foto')
@section('meta_description', 'Asisten memasak AI gratis: ubah bahan sisa di kulkas, batas anggaran belanja, atau foto makanan menjadi resep lengkap dengan estimasi harga dan gizi. Kurangi makanan terbuang.')
@section('shell', 'guest')

@section('guest_header')
    <x-glass-header :sticky="true" :mascot="true">
        <a href="{{ route('login') }}" class="guest-link inline-flex min-h-11 items-center px-3.5 text-base">Masuk</a>
        <a href="{{ route('register') }}" class="glass-cta hidden sm:inline-flex">Daftar gratis</a>
    </x-glass-header>
@endsection

@section('content')
{{-- For people of all ages: photos of real food, plain words, one thing per section. Drawings are kept for the pages after login.
     Photos: Unsplash License, names in the footer. Styles: resources/css/landing.css --}}
@php
    $foods = ['nasi' => 'Nasi', 'telur' => 'Telur', 'tomat' => 'Tomat', 'tempe' => 'Tempe', 'tahu' => 'Tahu', 'sawi' => 'Sawi', 'cabai' => 'Cabai', 'wortel' => 'Wortel'];
    $week = ['Senin' => 'Tumis buncis', 'Selasa' => 'Soto ayam', 'Rabu' => 'Ikan bakar', 'Kamis' => 'Lotek', 'Jumat' => 'Ayam goreng', 'Sabtu' => 'Nasi goreng', 'Minggu' => 'Nasi Padang']; // photos: images/menu
    $picked = ['nasi', 'telur', 'cabai']; // chosen before anyone taps; same result as the first recipe in fridge-demo.js

    $ways = [
        ['tahu-gejrot', 'Tahu goreng dengan sambal, cabai, dan bawang di meja kayu', 'Dari bahan yang ada', 'Tulis bahan dan alat masak yang kamu punya. Resepnya menyesuaikan.'],
        ['pasar', 'Pembeli dan penjual sayur di pasar', 'Dari uang belanja', 'Tulis batasnya, misalnya Rp&nbsp;15.000. Bahan dan porsinya diatur supaya cukup.'],
        ['nasi-goreng', 'Sepiring nasi goreng', 'Dari foto makanan', 'Foto makanan yang kamu suka, lalu dapatkan cara membuatnya di rumah.'],
    ];

    $questions = [
        ['Apakah FoodCycle gratis?', 'Ya, gratis. Kamu hanya perlu membuat akun dengan email atau akun Google.'],
        ['Saya jarang memakai web. Apakah susah?', 'Tidak. Setelah masuk, ada panduan bergambar yang menunjukkan langkahnya satu per satu.'],
        ['Apakah resepnya halal?', 'Pola makan halal sudah terpilih sejak awal, dan resepnya mengikuti pilihan itu. Untuk bahan kemasan, tetap periksa labelnya.'],
        ['Dari mana perkiraan harganya?', 'Dihitung oleh AI dari harga pasar pada umumnya, jadi harga di tempatmu bisa sedikit berbeda.'],
    ];
@endphp
<div class="land bg-white text-ink dark:bg-night dark:text-slate-50">

    <!-- Hero -->
    <section data-ground="dark" class="land-hero">
        <img src="{{ asset('images/depan/mi-goreng.jpg') }}" alt="Sepiring mi goreng dengan kerupuk, acar, dan cabai merah" class="land-hero-photo" fetchpriority="high">
        <div class="guest-wrap relative empty:hidden"><x-flash /></div>
        <div class="guest-wrap relative">
            <div class="land-hero-text">
                <h1>Masak enak dari bahan yang ada di rumah</h1>
                <p>Tulis bahan yang tersisa di dapur. FoodCycle membuatkan resepnya, lengkap dengan cara memasak dan perkiraan biayanya.</p>
                <div class="mt-8 flex flex-wrap items-center gap-3.5">
                    <a href="{{ route('register') }}" class="btn-sun min-h-14">Daftar gratis</a>
                    <a href="#coba" class="land-ghost">Lihat contohnya</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Try it: the recipe follows the ingredients -->
    <section id="coba" data-ground="theme" class="guest-wrap land-part" x-data="fridgeDemo(@js($picked))">
        <h2>Coba dulu, tidak perlu daftar</h2>
        <p class="land-lead">Ketuk bahan yang ada di rumahmu.</p>
        <div class="land-try">
            <div>
                <div class="land-foods" role="group" aria-label="Bahan yang ada di rumah">
                    @foreach($foods as $key => $label)
                        <button type="button" @click="toggle('{{ $key }}')" aria-pressed="{{ in_array($key, $picked) ? 'true' : 'false' }}" :aria-pressed="has('{{ $key }}') ? 'true' : 'false'">
                            <img src="{{ asset("images/bahan/{$key}.jpg") }}" alt="" width="420" height="420" loading="lazy">
                            <span>{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
                <p class="land-note">Delapan bahan ini hanya contoh. Setelah daftar, kamu bisa menulis bahan apa saja.</p>
            </div>

            <div class="land-recipe" data-ground="dark" aria-live="polite">
                <div x-show="recipe">
                    <div class="land-used" aria-hidden="true">
                        @foreach($foods as $key => $label)
                            <img src="{{ asset("images/bahan/{$key}.jpg") }}" alt="" width="420" height="420" x-show="recipe?.keys.includes('{{ $key }}')" @if(!in_array($key, $picked)) style="display: none" @endif>
                        @endforeach
                    </div>
                    <h3 x-text="recipe?.name">Nasi goreng telur pedas</h3>
                    <p class="land-facts" x-text="recipe?.meta">15 menit, sekitar Rp&nbsp;9.000 untuk 2&nbsp;porsi</p>
                    <p class="land-step"><b>Mulai dari sini.</b> <span x-text="recipe?.step">Ulek cabai dan bawang, tumis sampai harum, baru masukkan telur.</span></p>
                    <p class="land-left" x-show="recipe?.left" x-text="recipe?.left" style="display: none"></p>
                </div>
                <div x-show="!recipe" x-cloak>
                    <h3>Ada apa di dapurmu?</h3>
                    <p class="land-step">Ketuk dua atau tiga foto bahan. Resepnya langsung muncul di sini.</p>
                    <button type="button" class="land-ghost mt-6" @click="picked = ['nasi', 'telur']">Pakai nasi dan telur</button>
                </div>
                <a href="{{ route('register') }}" class="btn-sun" x-show="recipe">Daftar dan lihat resepnya</a>
            </div>
        </div>
    </section>

    <!-- Three ways -->
    <section data-ground="theme" class="bg-ice dark:bg-night-ice">
        <div class="guest-wrap land-part">
            <h2>Tiga cara mendapat resep</h2>
            <p class="land-lead">Pilih yang paling cocok dengan keadaan dapurmu hari ini.</p>
            <div class="land-ways">
                @foreach($ways as [$photo, $alt, $title, $text])
                    <article>
                        <img src="{{ asset("images/depan/{$photo}.jpg") }}" alt="{{ $alt }}" loading="lazy" width="1344" height="896">
                        <h3>{{ $title }}</h3>
                        <p>{!! $text !!}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <!-- What else it does: a week of food, what goes off first, what to buy -->
    <section data-ground="theme" class="guest-wrap land-part">
        <h2>Urusan dapur jadi lebih teratur</h2>

        <div class="land-help">
            <article>
                <h3>Menu seminggu sekali atur</h3>
                <p>Tujuh hari disusun dalam satu anggaran, jadi tidak bingung lagi mau masak apa.</p>
                <ol class="land-week">
                    @foreach($week as $day => $menu)
                        <li><img src="{{ asset('images/menu/'.Str::slug($menu).'.jpg') }}" alt="" width="360" height="480" loading="lazy"><b>{{ $day }}</b><span>{{ $menu }}</span></li>
                    @endforeach
                </ol>
            </article>

            <article>
                <h3>Bahan tidak sempat busuk</h3>
                <p>Catat isi kulkas dan tanggalnya. FoodCycle mengingatkan mana yang harus dimasak lebih dulu.</p>
                <div class="land-stock">
                    <img src="{{ asset('images/depan/sayur.jpg') }}" alt="Pare, timun, cabai, dan wortel di keranjang" width="1344" height="896" loading="lazy">
                    {{-- Signs like the price signs on a market stall; x and y = where the stick goes in --}}
                    <ul>
                        @foreach([['Pare', 'Besok', 31, 33, 'is-now'], ['Timun', '3 hari lagi', 79, 36, 'is-soon'], ['Cabai', '5 hari lagi', 21, 88, ''], ['Wortel', '12 hari lagi', 65, 84, '']] as [$name, $left, $x, $y, $state])
                            <li class="{{ $state }}" style="left: {{ $x }}%; top: {{ $y }}%">{{ $name }} <b>{{ $left }}</b></li>
                        @endforeach
                    </ul>
                </div>
            </article>

            <article>
                <h3>Daftar belanja dikirim ke WhatsApp</h3>
                <p>Bahan yang kurang dikumpulkan jadi satu daftar. Tinggal dibuka saat di pasar.</p>
                <div class="land-shop">
                    <img src="{{ asset('images/depan/belanja.jpg') }}" alt="Pembeli dan penjual di pasar" width="1134" height="1059" loading="lazy">
                    <div class="land-chat">
                        <b>Belanja minggu ini</b>
                        <ul>
                            <li>Ayam, 1 ekor</li>
                            <li>Ikan kembung, 1 kilo</li>
                            <li>Buncis, setengah kilo</li>
                            <li>Bawang merah, 2 ons</li>
                        </ul>
                    </div>
                </div>
            </article>
        </div>
    </section>

    <!-- Questions -->
    <section data-ground="theme" class="bg-ice dark:bg-night-ice">
        <div class="guest-wrap land-part land-ask">
            <h2>Yang sering ditanyakan</h2>
            <div>
                @foreach($questions as [$question, $answer])
                    <details @if($loop->first) open @endif>
                        <summary>{{ $question }}<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6l5 5 5-5"/></svg></summary>
                        <p>{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Closing -->
    <section data-ground="dark" class="land-end">
        <img src="{{ asset('images/depan/sate.jpg') }}" alt="" loading="lazy">
        <div class="guest-wrap relative">
            <h2>Masak yang ada dulu, belanja belakangan</h2>
            <p>Daftarnya gratis dan bisa langsung memakai akun Google.</p>
            <a href="{{ route('register') }}" class="btn-sun mt-7 min-h-14">Daftar gratis</a>
        </div>
    </section>

    <footer data-ground="dark" class="bg-brand-700 text-white">
        <div class="guest-wrap flex flex-wrap items-center justify-between gap-x-8 gap-y-4 py-7 text-[15px]">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2.5">
                <img src="{{ asset('images/brand-text.png') }}" alt="FoodCycle" class="h-[34px] w-auto">
                <span>Masak cerdas, tanpa sisa.</span>
            </div>
            <div class="max-w-[46em]">
                <p>&copy; {{ date('Y') }} FoodCycle. Estimasi harga dan gizi dihitung oleh AI.</p>
                <details class="land-names">
                    <summary>Foto dari Unsplash</summary>
                    <p>R Eris, Aldino Hartan Putra, Alex Hudson, Megan Thomas, Fairuz Zaki, Hugo Kruip, Haryo Setyadi, Zoshua Colah, Subagus Indra, Faisal, Inna Safa, Muhammad Fawdy, Iosi Pratama, nji&rsquo;s photo, dan Falaq Lazuardi.</p>
                </details>
            </div>
        </div>
    </footer>
</div>
@endsection
