@extends('layouts.app')

@section('title', 'Daftar - FoodCycle')

@section('shell', 'guest')

@section('guest_header')
    <x-glass-header :mascot="true">
        <a href="{{ route('login') }}" class="glass-cta">Masuk</a>
    </x-glass-header>
@endsection

@section('content')
<x-auth-layout title="Daftar gratis" :wide="true" headline="Mulai dari isi kulkasmu"
               lead="Susun resep dari bahan sisa, atur menu 7 hari dalam satu anggaran, dan dapat pengingat sebelum bahan kedaluwarsa.">
    <x-slot:art>
        <div class="flex items-end gap-6" aria-hidden="true">
            <x-kitchen.open-fridge class="w-[min(80%,460px)] shrink-0" />
            <x-food.nasi class="max-w-[104px]" />
        </div>
    </x-slot:art>
    <x-google-button label="Daftar dengan Google" />

    <form class="space-y-4" action="{{ route('register') }}" method="POST">
        @csrf
        <x-auth-field name="name" label="Nama lengkap" :value="old('name')" autocomplete="name" placeholder="Nama kamu" required autofocus />
        <x-auth-field name="email" label="Email" type="email" :value="old('email')" autocomplete="email" placeholder="nama@email.com" required />

        <div>
            <div class="grid gap-x-3 gap-y-4 sm:grid-cols-2">
                <x-auth-field name="password" label="Kata sandi" :secret="true" autocomplete="new-password" placeholder="Minimal 6 karakter" required />
                <x-auth-field name="password_confirmation" label="Ulangi kata sandi" :secret="true" autocomplete="new-password" placeholder="Ketik sekali lagi" required />
            </div>
            <label class="mt-1 flex min-h-11 w-fit cursor-pointer items-center gap-2.5 text-base">
                <input type="checkbox" class="guest-check" x-model="show"> Tampilkan kata sandi
            </label>
        </div>

        <fieldset>
            <legend class="guest-label">Pola makanmu <span class="font-normal text-ink-soft dark:text-[#b4c5de]">(bisa diubah nanti)</span></legend>
            <div class="mt-2 grid grid-cols-2 gap-2">
                @foreach(['Halal', 'Vegetarian', 'Rendah Gula', 'Tinggi Protein'] as $diet)
                    <label class="diet-option group">
                        <input type="checkbox" name="dietary_preferences[]" value="{{ $diet }}" @checked(in_array($diet, old('dietary_preferences', ['Halal']))) class="sr-only">
                        {{ ucfirst(strtolower($diet)) }}
                        <svg class="hidden size-[15px] group-has-checked:block" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8.5 6.5 12 13 4.5"/></svg>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <button type="submit" class="btn-sun mt-1.5 w-full">Daftar</button>
    </form>

    <x-slot:footer>
        Sudah punya akun? <a href="{{ route('login') }}" class="guest-link text-brand-700 dark:text-[#a9cbff]">Masuk</a>
    </x-slot:footer>
</x-auth-layout>
@endsection
