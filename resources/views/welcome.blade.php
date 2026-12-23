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
@php
    $foods = ['nasi' => 'Nasi', 'telur' => 'Telur', 'tomat' => 'Tomat', 'tempe' => 'Tempe', 'tahu' => 'Tahu', 'sawi' => 'Sawi', 'cabai' => 'Cabai', 'wortel' => 'Wortel'];
    $picked = ['nasi', 'telur', 'cabai']; // what the shelf shows before anyone taps; same result as the first recipe in fridge-demo.js

    $modes = [
        ['Dari bahan dan alat', 'Tulis bahan yang ada dan alat masak yang kamu punya. Cuma ada rice cooker? Resepnya pakai rice cooker.'],
        ['Dari anggaran', 'Tentukan batas belanja, misalnya Rp&nbsp;15.000. Setiap bahan diberi harga pasar dan totalnya dijaga tetap di bawah anggaran.'],
        ['Dari foto', 'Foto makanan di restoran atau media sosial, lalu dapatkan resep untuk membuatnya sendiri di rumah.'],
    ];
    $heading = 'font-display leading-[1.05] text-balance text-4xl sm:text-5xl lg:text-[58px]/[1.05]';
@endphp
<div class="bg-white text-[17px]/[1.6] text-ink dark:bg-night dark:text-slate-50">

    <!-- Hero: the open fridge -->
    <section data-ground="dark" class="overflow-hidden bg-brand-700 pt-[84px] text-white" x-data="fridgeDemo(@js($picked))">
        <div class="guest-wrap empty:hidden"><x-flash /></div>

        <div class="guest-wrap grid items-end gap-x-14 gap-y-[150px] pt-7 pb-11 lg:grid-cols-[minmax(0,1fr)_minmax(0,440px)] lg:pt-20 lg:pb-16 xl:pt-11">
            <div>
                <h1 class="font-display text-[clamp(56px,8.6vw,124px)]/[0.96] text-balance text-cream">Ada apa di kulkasmu?</h1>
                <p class="mt-6 max-w-[33em] text-[19px]/[1.6] text-[#e4eefc]">
                    Ketuk bahan di rak. FoodCycle menyusun resepnya untukmu, lengkap dengan langkah, estimasi harga, dan nilai gizi.
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-2.5">
                    <a href="{{ route('register') }}" class="btn-sun">Daftar gratis</a>
                    <a href="{{ route('login') }}" class="guest-link inline-flex min-h-11 items-center">Saya sudah punya akun</a>
                </div>
            </div>

            <!-- Recipe card held by the mascot -->
            <div class="relative">
                <img src="{{ asset('images/mascot.png') }}" alt="" class="mascot-peek">
                <div data-ground="light" class="rounded-md bg-white px-[30px] pt-[38px] pb-6 text-ink" aria-live="polite">
                    <div x-show="recipe">
                        <h2 class="font-display text-[33px]/[1.1] text-balance" x-text="recipe?.name">Nasi goreng telur pedas</h2>
                        <p class="mt-2 text-base text-ink-soft" x-text="recipe?.meta">15 menit, sekitar Rp&nbsp;9.000 untuk 2&nbsp;porsi</p>
                        <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-[18px] gap-y-2 text-base/normal">
                            <dt class="font-bold">Dipakai</dt><dd x-text="recipe?.used">Nasi, telur, dan cabai</dd>
                            <dt class="font-bold">Mulai dari</dt><dd x-text="recipe?.step">Ulek cabai dan bawang, tumis sampai harum, baru masukkan telur.</dd>
                            <dt class="font-bold">Masih sisa</dt><dd x-text="recipe?.left">Tidak ada, semua terpakai</dd>
                        </dl>
                    </div>
                    <div x-show="!recipe" x-cloak>
                        <h2 class="font-display text-[33px]/[1.1]">Raknya belum dipilih</h2>
                        <p class="mt-2 text-base text-ink-soft">Ketuk satu bahan di bawah untuk melihat contoh resepnya.</p>
                    </div>
                    <p class="mt-4 border-t-2 border-dashed border-[#b9cbe0] pt-3.5 text-sm text-ink-soft">
                        Ini contoh. Setelah daftar, resepnya mengikuti alat masak dan dietmu.
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-4 gap-y-6 sm:grid-cols-8" role="group" aria-label="Pilih bahan yang ada di kulkasmu">
            @foreach($foods as $key => $label)
                <button type="button" class="shelf-item" @click="toggle('{{ $key }}')"
                        aria-pressed="{{ in_array($key, $picked) ? 'true' : 'false' }}" :aria-pressed="has('{{ $key }}') ? 'true' : 'false'">
                    <span class="shelf-item-art"><x-dynamic-component :component="'food.' . $key" /></span>
                    <span class="shelf-item-lip" data-ground="theme"><span class="shelf-item-tag">{{ $label }}</span></span>
                </button>
            @endforeach
        </div>
    </section>

    <!-- Three ways to start, standing on the next shelf -->
    <section data-ground="theme" class="bg-ice dark:bg-night-ice">
        <div class="guest-wrap pt-20">
            <h2 class="{{ $heading }}">Mulai dari bahan, uang, atau foto</h2>
            <p class="mt-3 text-[19px]/[1.6] text-ink-soft dark:text-[#b4c5de]">Pilih yang paling cocok dengan kondisi dapurmu hari ini.</p>
        </div>

        {{-- Phone: one shelf per item. From md up the three items share one full-width shelf, drawn once behind the columns. --}}
        <div class="relative">
            <div class="absolute inset-x-0 top-[330px] bottom-0 hidden bg-white md:block dark:bg-night" aria-hidden="true"><div class="shelf-board"></div></div>
            <div class="relative mx-auto max-w-[77.5rem] md:grid md:grid-cols-3 md:gap-x-7 md:px-[clamp(1rem,4vw,3rem)] lg:gap-x-14">
                @foreach($modes as $i => [$title, $text])
                    <div>
                        <div class="flex items-end px-4 pt-11 md:h-[330px] md:px-0 md:pt-0">
                            @if($i === 0)
                                <x-food.rice-cooker class="max-w-[310px]" />
                            @elseif($i === 1)
                                <div class="receipt relative z-[1] -mb-[22px] text-[15px]/[1.4]">
                                    <p class="font-display text-[21px]/[1.15]">Tumis sawi tahu telur</p>
                                    <ul class="my-3.5 space-y-[7px]">
                                        @foreach(['Tahu, 5 potong' => '4.000', 'Sawi hijau, 1 ikat' => '3.000', 'Telur, 2 butir' => '5.000', 'Cabai rawit' => '2.000'] as $item => $price)
                                            <li class="flex justify-between gap-3"><span>{{ $item }}</span><span>{{ $price }}</span></li>
                                        @endforeach
                                    </ul>
                                    <div class="space-y-[5px] border-t-2 border-dashed border-[#9db1cc] pt-3">
                                        <p class="flex items-baseline justify-between"><span class="font-bold">Total</span><span class="font-display text-[25px]/[1.4]">Rp 14.000</span></p>
                                        <p class="flex justify-between gap-3"><span>Batas belanja</span><span>Rp 15.000</span></p>
                                    </div>
                                </div>
                            @else
                                <x-food.phone-photo class="max-w-[196px]" />
                            @endif
                        </div>
                        <div class="shelf-board md:invisible"></div>
                        <div class="bg-white px-4 pt-6 pb-9 md:bg-transparent md:px-0 md:pb-0 dark:bg-night md:dark:bg-transparent">
                            <h3 class="font-display text-[28px]/[1.15]">{{ $title }}</h3>
                            <p class="mt-2.5 text-ink-soft dark:text-[#b4c5de]">{!! $text !!}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Everything around the recipe -->
    <section data-ground="theme" class="guest-wrap pt-20 pb-14 lg:pt-26 lg:pb-18">
        <h2 class="{{ $heading }} mb-11 max-w-[15em]">Stok, menu, dan belanja di satu tempat</h2>

        @php $feature = 'grid items-center gap-x-18 gap-y-6 border-t border-[#cfdceb] py-8 lg:grid-cols-[minmax(0,4fr)_minmax(0,7fr)] lg:py-11 dark:border-[#2b4168]'; @endphp

        <div class="{{ $feature }}">
            <div>
                <h3 class="font-display text-[28px]/[1.15]">Stok dapur</h3>
                <p class="mt-2.5 text-ink-soft dark:text-[#b4c5de]">Catat isi kulkas beserta tanggal kedaluwarsanya. FoodCycle mengingatkan bahan yang harus segera dimasak.</p>
            </div>
            <ul class="grid grid-cols-2 gap-x-5 gap-y-6 md:grid-cols-4 lg:grid-cols-2 xl:grid-cols-4">
                @foreach([
                    ['sawi', 'Sawi', 'Besok', 'bg-[#c93a08] text-white'],
                    ['tahu', 'Tahu', '2 hari lagi', 'bg-sun text-ink'],
                    ['telur', 'Telur', '9 hari lagi', 'bg-[#d5e4f6] text-ink'],
                    ['wortel', 'Wortel', '12 hari lagi', 'bg-[#d5e4f6] text-ink'],
                ] as [$key, $name, $expiry, $color])
                    <li class="flex items-center gap-3.5">
                        <span class="w-[52px] shrink-0"><x-dynamic-component :component="'food.' . $key" /></span>
                        <span>
                            <span class="block font-bold">{{ $name }}</span>
                            <span class="mt-1 inline-block rounded-[3px] px-2 py-1 text-sm font-semibold whitespace-nowrap {{ $color }}">{{ $expiry }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="{{ $feature }}">
            <div>
                <h3 class="font-display text-[28px]/[1.15]">Menu mingguan</h3>
                <p class="mt-2.5 text-ink-soft dark:text-[#b4c5de]">Susun menu 7 hari sekaligus dalam satu anggaran, lengkap dengan daftar belanja gabungan.</p>
            </div>
            <dl class="grid divide-y divide-[#cfdceb] rounded border border-[#cfdceb] text-[15px]/[1.4] sm:grid-cols-7 sm:divide-x sm:divide-y-0 dark:divide-[#2b4168] dark:border-[#2b4168]">
                @foreach(['Senin' => 'Oseng tempe', 'Selasa' => 'Sayur asem', 'Rabu' => 'Telur balado', 'Kamis' => 'Tumis sawi tahu', 'Jumat' => 'Soto ayam', 'Sabtu' => 'Nasi goreng', 'Minggu' => 'Capcay'] as $day => $menu)
                    <div class="grid grid-cols-[72px_1fr] px-3.5 py-3 sm:block sm:px-2.5 sm:pb-4">
                        <dt class="font-bold">{{ $day }}</dt>
                        <dd class="text-ink-soft dark:text-[#b4c5de]">{{ $menu }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="{{ $feature }}">
            <div>
                <h3 class="font-display text-[28px]/[1.15]">Daftar belanja</h3>
                <p class="mt-2.5 text-ink-soft dark:text-[#b4c5de]">Ubah bahan resep menjadi daftar belanja dan kirim langsung ke WhatsApp.</p>
            </div>
            <div class="justify-self-start rounded-2xl rounded-br bg-[#d8f3c8] px-5 py-4 text-base/[1.6] text-ink">
                <p class="font-bold">Belanja minggu ini</p>
                <p>Tahu, 10 potong<br>Sawi hijau, 2 ikat<br>Telur, setengah kilo<br>Cabai rawit, 1 ons</p>
            </div>
        </div>

        <div class="{{ $feature }}">
            <div>
                <h3 class="font-display text-[28px]/[1.15]">Jejak hemat</h3>
                <p class="mt-2.5 text-ink-soft dark:text-[#b4c5de]">Lihat berapa resep yang kamu masak dan berapa bahan sisa yang berhasil diselamatkan.</p>
            </div>
            <div>
                <div class="flex flex-wrap items-end gap-x-[18px] gap-y-3.5" aria-hidden="true">
                    @foreach(['sawi', 'tahu', 'tempe', 'tomat', 'wortel', 'cabai', 'telur'] as $key)
                        <span class="w-[62px]"><x-dynamic-component :component="'food.' . $key" /></span>
                    @endforeach
                </div>
                <p class="mt-4 font-semibold">7 bahan sisa selamat bulan ini</p>
            </div>
        </div>
    </section>

    <!-- Closing: how to start -->
    <section data-ground="light" class="bg-sun text-ink">
        <div class="guest-wrap grid items-center gap-x-[88px] gap-y-10 py-14 lg:grid-cols-[minmax(0,6fr)_minmax(0,5fr)] lg:pt-20 lg:pb-[84px]">
            <div>
                <h2 class="font-display text-[clamp(40px,5.6vw,76px)]/none text-balance">Masak yang ada dulu, belanja belakangan</h2>
                <div class="mt-7 flex flex-wrap items-center gap-x-5 gap-y-3">
                    <a href="{{ route('register') }}" class="btn-sun bg-ink text-white hover:bg-brand-900 focus-visible:outline-ink">Daftar gratis</a>
                    <span class="font-medium">Bisa langsung pakai akun Google.</span>
                </div>
            </div>
            <ol class="space-y-[22px] text-lg/[1.55]">
                @foreach(['Daftar gratis dan atur preferensi diet serta alat masakmu.', 'Masukkan bahan, anggaran, atau unggah foto makanan.', 'Dapatkan resep lengkap, simpan, bagikan, atau masak ulang dengan variasi lain.'] as $i => $step)
                    <li class="grid grid-cols-[44px_1fr] items-baseline"><span class="font-display text-[34px]/none" aria-hidden="true">{{ $i + 1 }}</span><span>{{ $step }}</span></li>
                @endforeach
            </ol>
        </div>
    </section>

    <footer data-ground="dark" class="bg-brand-700 text-white">
        <div class="guest-wrap flex flex-wrap items-center justify-between gap-x-8 gap-y-4 py-7 text-[15px]">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2.5">
                <span class="flex items-center gap-2.5">
                    <img src="{{ asset('images/mascot.png') }}" alt="" class="h-11 w-auto">
                    <img src="{{ asset('images/brand-text.png') }}" alt="FoodCycle" class="h-[34px] w-auto">
                </span>
                <span>Masak cerdas, tanpa sisa.</span>
            </div>
            <p>&copy; {{ date('Y') }} FoodCycle. Estimasi harga dan gizi dihitung oleh AI.</p>
        </div>
    </footer>
</div>
@endsection
