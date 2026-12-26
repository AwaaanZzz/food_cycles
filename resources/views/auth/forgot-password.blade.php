@extends('layouts.app')

@section('title', 'Lupa Kata Sandi - FoodCycle')

@section('shell', 'guest')

@section('guest_header')
    <x-glass-header :mascot="true" tone="busy">
        <a href="{{ route('login') }}" class="glass-cta">Masuk</a>
    </x-glass-header>
@endsection

@section('content')
<x-auth-layout title="Lupa kata sandi?" subtitle="Masukkan email akunmu. Kami akan mengirim tautan untuk membuat kata sandi baru.">
    <form class="space-y-[18px]" action="{{ route('password.email') }}" method="POST">
        @csrf
        <x-auth-field name="email" label="Email" type="email" :value="old('email')" autocomplete="email" placeholder="nama@email.com" required autofocus />
        <button type="submit" class="btn-sun w-full">Kirim tautan reset</button>
    </form>

    <x-slot:footer>
        Sudah ingat? <a href="{{ route('login') }}" class="guest-link text-brand-700 dark:text-[#a9cbff]">Kembali masuk</a>
    </x-slot:footer>
</x-auth-layout>
@endsection
