@extends('layouts.app')

@section('title', 'FoodCycle AI - Masak Cerdas dari Bahan Sisa, Anggaran & Foto')
@section('meta_description', 'Asisten memasak AI gratis: ubah bahan sisa di kulkas, batas anggaran belanja, atau foto makanan menjadi resep lengkap dengan estimasi harga dan gizi. Kurangi makanan terbuang.')
@section('shell', 'guest')

@section('guest_header')
    <x-glass-header :sticky="true" :mascot="true" tone="busy">
        <a href="{{ route('login') }}" class="guest-link inline-flex min-h-11 items-center px-3.5 text-base">Masuk</a>
        <a href="{{ route('register') }}" class="glass-cta hidden sm:inline-flex">Daftar gratis</a>
    </x-glass-header>
@endsection

@section('content')
{{-- One long table in the morning light, from the raw ingredients to the empty plate at the end. The same table as the login
     and register pages: light through the window, a checked cloth, photos of real food without their background.
     Photos: Unsplash License, names in the footer. Styles: resources/css/landing.css, pictures: public/images/meja --}}
@php
    $table = fn (string $name) => asset("images/meja/{$name}.webp");
    $foods = ['nasi' => 'Nasi', 'telur' => 'Telur', 'tomat' => 'Tomat', 'tempe' => 'Tempe', 'tahu' => 'Tahu', 'sawi' => 'Sawi', 'cabai' => 'Cabai', 'wortel' => 'Wortel'];
    $picked = ['nasi', 'telur', 'cabai']; // chosen before anyone taps; same result as the first recipe in fridge-demo.js
    $week = ['Senin' => 'Tahu gejrot', 'Selasa' => 'Soto ayam', 'Rabu' => 'Sate ayam', 'Kamis' => 'Tumis buncis', 'Jumat' => 'Ayam goreng', 'Sabtu' => 'Nasi goreng', 'Minggu' => 'Nasi Padang'];

    $questions = [
        ['Apakah FoodCycle gratis?', 'Ya, gratis. Kamu hanya perlu membuat akun dengan email atau akun Google.'],
        ['Saya jarang memakai web. Apakah susah?', 'Tidak. Setelah masuk, ada panduan bergambar yang menunjukkan langkahnya satu per satu.'],
        ['Apakah resepnya halal?', 'Pola makan halal sudah terpilih sejak awal, dan resepnya mengikuti pilihan itu. Untuk bahan kemasan, tetap periksa labelnya.'],
        ['Dari mana perkiraan harganya?', 'Dihitung oleh AI dari harga pasar pada umumnya, jadi harga di tempatmu bisa sedikit berbeda.'],
    ];
@endphp
<div class="land" style="--window: url('{{ $table('jendela') }}')">
    {{-- Dark mode: only what is fully opaque stays, so the soft shadow in the pictures goes (see landing.css) --}}
    <svg class="absolute size-0" aria-hidden="true">
        <filter id="land-cutout" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB"><feComponentTransfer><feFuncA type="linear" slope="3.4" intercept="-2.4"/></feComponentTransfer></filter>
    </svg>

    {{-- The first two sections share one cloth: the cooked dish lies on its upper half, the recipe on the lower half --}}
    <div class="land-table" data-ground="busy">
        <div class="land-light" aria-hidden="true"></div>
        <div class="land-serve">
            <img src="{{ $table('kain') }}" alt="" class="land-cloth">
            <img src="{{ $table('papan') }}" srcset="{{ $table('papan-hp') }} 900w, {{ $table('papan') }} 1480w" sizes="(min-width: 64rem) calc(35vw + 400px), 560px"
                 alt="Sepiring mi goreng dengan kerupuk dan acar di atas talenan kayu, di sebelahnya cabai merah dan bawang putih" class="land-board" fetchpriority="high">
            <p class="land-card land-dish" aria-hidden="true"><b>Mi goreng sayur</b>20 menit, sekitar Rp&nbsp;15.000</p>
        </div>
        <div class="land-light is-over" aria-hidden="true"></div>

        <!-- Hero -->
        <section class="land-hero guest-wrap">
            <div class="empty:hidden"><x-flash /></div>
            <h1>Masak enak dari bahan yang ada di rumah</h1>
            <p>Tulis bahan yang tersisa di dapur. FoodCycle membuatkan resepnya, lengkap dengan cara memasak dan perkiraan biayanya.</p>
            <div class="mt-8 flex flex-wrap items-center gap-3 sm:gap-3.5">
                <a href="{{ route('register') }}" class="btn-sun min-h-14 max-sm:px-5">Daftar gratis</a>
                <a href="#coba" class="land-ghost max-sm:px-4">Lihat contohnya</a>
            </div>
        </section>

        <!-- Try it: the recipe follows the ingredients -->
        <section id="coba" class="guest-wrap land-try" x-data="fridgeDemo(@js($picked))">
            <div>
                <h2>Coba dulu, <span class="whitespace-nowrap">tidak perlu daftar</span></h2>
                <p class="land-lead">Ketuk bahan yang ada di rumahmu.</p>
                <div class="land-bowls" role="group" aria-label="Bahan yang ada di rumah">
                    @foreach($foods as $key => $label)
                        <button type="button" @click="toggle('{{ $key }}')" aria-pressed="{{ in_array($key, $picked) ? 'true' : 'false' }}" :aria-pressed="has('{{ $key }}') ? 'true' : 'false'">
                            <span class="land-bowl"><img src="{{ $table("mangkuk-{$key}") }}" alt="" width="340" height="340" loading="lazy"></span>
                            <span>{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
                <p class="land-note">Delapan bahan ini hanya contoh. Setelah daftar, kamu bisa menulis bahan apa saja.</p>
            </div>

            <div class="land-recipe" aria-live="polite">
                <div x-show="recipe">
                    <div class="land-used" aria-hidden="true">
                        @foreach($foods as $key => $label)
                            <span class="land-bowl" x-show="recipe?.keys.includes('{{ $key }}')" @if(!in_array($key, $picked)) style="display: none" @endif><img src="{{ $table("mangkuk-{$key}") }}" alt="" width="340" height="340"></span>
                        @endforeach
                    </div>
                    <h3 x-text="recipe?.name">Nasi goreng telur pedas</h3>
                    <p class="land-facts" x-text="recipe?.meta">15 menit, sekitar Rp&nbsp;9.000 untuk 2&nbsp;porsi</p>
                    <p class="land-step"><b>Mulai dari sini.</b> <span x-text="recipe?.step">Ulek cabai dan bawang, tumis sampai harum, baru masukkan telur.</span></p>
                    <p class="land-left" x-show="recipe?.left" x-text="recipe?.left" style="display: none"></p>
                </div>
                <div x-show="!recipe" x-cloak>
                    <h3>Ada apa di dapurmu?</h3>
                    <p class="land-step">Ketuk dua atau tiga mangkuk bahan. Resepnya langsung muncul di sini.</p>
                    <button type="button" class="land-ghost mt-6" @click="picked = ['nasi', 'telur']">Pakai nasi dan telur</button>
                </div>
                <a href="{{ route('register') }}" class="btn-sun" x-show="recipe">Daftar dan lihat resepnya</a>
            </div>
        </section>
    </div>

    <!-- Three ways: what you have in your hand -->
    <section class="land-sheet" data-ground="busy">
        <div class="land-light" aria-hidden="true"></div>
        <div class="guest-wrap land-part">
            <h2>Tiga cara mendapat resep</h2>
            <p class="land-lead">Pilih yang paling cocok dengan keadaan dapurmu hari ini.</p>
            <div class="land-ways">
                <article>
                    <div class="land-thing" aria-hidden="true">
                        <div class="land-note-page">Sisa di rumah:<br>nasi 1 piring<br>telur 2 butir<br>cabai 5<br>sawi seikat</div>
                    </div>
                    <h3>Dari bahan yang ada</h3>
                    <p>Tulis bahan dan alat masak yang kamu punya. Resepnya menyesuaikan.</p>
                </article>
                <article>
                    <div class="land-thing" aria-hidden="true">
                        <div class="land-slip">
                            <dl>
                                <div><dt>Tempe 1 papan</dt><dd>5.000</dd></div>
                                <div><dt>Kangkung 1 ikat</dt><dd>3.000</dd></div>
                                <div><dt>Cabai, bawang</dt><dd>4.000</dd></div>
                                <div><dt>Jumlah</dt><dd>12.000</dd></div>
                                <div><dt>Uang belanja</dt><dd>15.000</dd></div>
                                <div><dt>Masih sisa</dt><dd>3.000</dd></div>
                            </dl>
                        </div>
                    </div>
                    <h3>Dari uang belanja</h3>
                    <p>Tulis batasnya, misalnya Rp&nbsp;15.000. Bahan dan porsinya diatur supaya cukup.</p>
                </article>
                <article>
                    <div class="land-thing is-photo" aria-hidden="true">
                        <img src="{{ $table('nasi-goreng') }}" alt="" loading="lazy">
                        <div class="land-phone"><i><img src="{{ $table('nasi-goreng') }}" alt="" loading="lazy"></i></div>
                    </div>
                    <h3>Dari foto makanan</h3>
                    <p>Foto makanan yang kamu suka, lalu dapatkan cara membuatnya di rumah.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- A week of food on a long runner -->
    <section class="land-week" data-ground="busy">
        <div class="land-light" aria-hidden="true"></div>
        <div class="guest-wrap">
            <h2>Menu seminggu sekali atur</h2>
            <p class="land-lead">Tujuh hari disusun dalam satu anggaran, jadi tidak bingung lagi mau masak apa.</p>
        </div>
        <div class="land-runner">
            <picture>
                <source media="(min-width: 64rem)" srcset="{{ $table('taplak-panjang') }}">
                <img src="{{ $table('kain-penuh') }}" alt="" loading="lazy">
            </picture>
            <ol>
                @foreach($week as $day => $menu)
                    <li class="is-{{ Str::slug($menu) }}"><img src="{{ $table('menu-'.Str::slug($menu)) }}" alt="" loading="lazy"><p class="land-card"><b>{{ $day }}</b>{{ $menu }}</p></li>
                @endforeach
            </ol>
        </div>
    </section>

    <!-- What goes off first, and what to buy -->
    <section class="land-checks" data-ground="busy">
        <div class="land-stock">
            <img src="{{ asset('images/depan/sayur.jpg') }}" alt="Pare, timun, cabai, dan wortel di keranjang" width="1344" height="896" loading="lazy">
            {{-- Signs like the price signs on a market stall; x and y = where the stick goes in --}}
            <ul>
                @foreach([['Pare', 'Besok', 31, 33, 'is-now'], ['Timun', '3 hari lagi', 79, 36, 'is-soon'], ['Cabai', '5 hari lagi', 21, 88, ''], ['Wortel', '12 hari lagi', 65, 84, '']] as [$name, $left, $x, $y, $state])
                    <li class="{{ $state }}" style="left: {{ $x }}%; top: {{ $y }}%">{{ $name }} <b>{{ $left }}</b></li>
                @endforeach
            </ul>
        </div>
        <div class="land-say">
            <h2>Bahan tidak sempat busuk</h2>
            <p>Catat isi kulkas dan tanggalnya. FoodCycle mengingatkan mana yang harus dimasak lebih dulu.</p>
        </div>
        <div class="land-say">
            <h2>Daftar belanja dikirim ke WhatsApp</h2>
            <p>Bahan yang kurang dikumpulkan jadi satu daftar. Tinggal dibuka saat di pasar.</p>
        </div>
        <div class="land-shop">
            <img src="{{ asset('images/depan/pasar.jpg') }}" alt="Pembeli dan penjual sayur di pasar" width="1344" height="896" loading="lazy">
            <div class="land-chat">
                <b>Belanja minggu ini</b>
                <ul>
                    <li>Ayam, 1 ekor</li>
                    <li>Tahu, 10 potong</li>
                    <li>Buncis, setengah kilo</li>
                    <li>Bawang merah, 2 ons</li>
                </ul>
                <small aria-hidden="true">07.12<svg viewBox="0 0 19 11" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m1 6 3.4 3.6L11.6 1M7.4 8.4l1.2 1.2L15.8 1"/></svg></small>
            </div>
        </div>
    </section>

    <!-- Questions -->
    <section class="land-sheet is-turned" data-ground="busy">
        <div class="land-light" aria-hidden="true"></div>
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

    <!-- Closing: your own plate is still empty -->
    <section class="land-end" data-ground="busy" style="--cloth: url('{{ $table('kain-penuh') }}')">
        <div aria-hidden="true">
            @foreach(['tahu-gejrot', 'soto-ayam', 'sate-ayam', 'ayam-goreng', 'nasi-padang', 'tumis-buncis'] as $dish)
                <img src="{{ $table("menu-{$dish}") }}" alt="" loading="lazy" class="is-{{ $dish }}">
            @endforeach
        </div>
        <div class="land-plate">
            <h2>Masak yang ada dulu, <span>belanja belakangan</span></h2>
            <p>Daftarnya gratis dan bisa langsung memakai akun Google.</p>
            <a href="{{ route('register') }}" class="btn-sun min-h-14">Daftar gratis</a>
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
