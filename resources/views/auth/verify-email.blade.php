@extends('layouts.app')

@section('title', 'Verifikasi Email - FoodCycle')
@section('shell', 'bleed')

@section('content')
<x-auth-layout title="Verifikasi emailmu" headline="Satu langkah lagi" lead="Email yang sudah diverifikasi membuat akunmu bisa dipulihkan kalau lupa kata sandi.">
    <p class="text-base/[1.6]">
        Kami sudah mengirim tautan verifikasi ke <span class="font-bold break-words">{{ auth()->user()->email }}</span>. Buka email itu, lalu klik tautannya.
    </p>
    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
        @csrf
        <button type="submit" class="btn-sun w-full">Kirim ulang tautan</button>
    </form>

    <x-slot:footer>
        <a href="{{ route('dashboard') }}" class="guest-link text-brand-700 dark:text-[#a9cbff]">Nanti saja, lanjut ke Beranda</a>
    </x-slot:footer>
</x-auth-layout>
@endsection
