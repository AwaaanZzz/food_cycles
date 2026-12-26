@extends('layouts.app')

@section('title', 'Atur Ulang Kata Sandi - FoodCycle')

@section('shell', 'guest')

@section('guest_header')
    <x-glass-header :mascot="true" tone="busy">
        <a href="{{ route('login') }}" class="glass-cta">Masuk</a>
    </x-glass-header>
@endsection

@section('content')
<x-auth-layout title="Buat kata sandi baru" subtitle="Minimal 6 karakter. Gunakan kombinasi yang mudah kamu ingat.">
    <form class="space-y-[18px]" action="{{ route('password.update') }}" method="POST">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-auth-field name="email" label="Email" type="email" :value="old('email', $email)" autocomplete="email" required />
        <x-auth-field name="password" label="Kata sandi baru" :secret="true" autocomplete="new-password" placeholder="Minimal 6 karakter" required autofocus />
        <x-auth-field name="password_confirmation" label="Ulangi kata sandi baru" :secret="true" autocomplete="new-password" placeholder="Ketik sekali lagi" required />

        <label class="flex w-fit cursor-pointer items-center gap-2.5 text-base">
            <input type="checkbox" class="guest-check" x-model="show"> Tampilkan kata sandi
        </label>

        <button type="submit" class="btn-sun w-full">Simpan kata sandi baru</button>
    </form>
</x-auth-layout>
@endsection
