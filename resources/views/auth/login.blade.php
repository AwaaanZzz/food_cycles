@extends('layouts.app')

@section('title', 'Masuk - FoodCycle')

@section('shell', 'guest')

@section('guest_header')
    <x-glass-header :mascot="true" tone="busy">
        <a href="{{ route('register') }}" class="glass-cta">Daftar<span class="max-sm:hidden">&nbsp;gratis</span></a>
    </x-glass-header>
@endsection

@section('content')
<x-auth-layout title="Masuk">
    <x-google-button label="Masuk dengan Google" />

    <form class="space-y-[18px]" action="{{ route('login') }}" method="POST">
        @csrf
        <x-auth-field name="email" label="Email" type="email" :value="old('email')" autocomplete="email" placeholder="nama@email.com" required autofocus />

        <x-auth-field name="password" label="Kata sandi" :secret="true" :reveal="true" autocomplete="current-password" placeholder="Kata sandimu" required>
            <x-slot:aside><a href="{{ route('password.request') }}" class="guest-link text-[15px] text-brand-700 dark:text-[#a9cbff]">Lupa kata sandi?</a></x-slot:aside>
        </x-auth-field>

        <label class="flex w-fit cursor-pointer items-center gap-2.5 text-base">
            <input type="checkbox" name="remember" class="guest-check"> Ingat saya
        </label>

        <button type="submit" class="btn-sun w-full">Masuk</button>
    </form>

    <x-slot:footer>
        Belum punya akun? <a href="{{ route('register') }}" class="guest-link text-brand-700 dark:text-[#a9cbff]">Daftar gratis</a>
    </x-slot:footer>
</x-auth-layout>
@endsection
