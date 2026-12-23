@extends('layouts.app')

@section('title', 'Profil - FoodCycle')
@section('shell', 'bleed')

@section('content')
{{-- Made for people who are new to websites: one list per subject, every row says what it is, what it is now, and has one button with a word on it.
     Forms open in a window (components/window). Styles: resources/css/profile.css --}}
@php
    use App\Support\Character;
    use App\Support\KitchenSetup;

    $me = Character::of($user);
    $letter = mb_strtoupper(mb_substr($user->name, 0, 1));
    $tools = array_map(fn (string $name) => KitchenSetup::TOOLS[$name]['label'], KitchenSetup::tools($user->available_tools));
    $more = count($tools) - 3;
    $toolText = $tools ? \Illuminate\Support\Str::ucfirst(mb_strtolower(implode(', ', array_slice($tools, 0, 3)))) . ($more > 0 ? ", dan {$more} lainnya" : '') : 'Belum dipilih';
    $dietText = \Illuminate\Support\Str::ucfirst(mb_strtolower(implode(', ', $user->dietary_preferences ?: ['bebas'])));
    $wrong = fn (string ...$fields) => $errors->hasAny($fields);
@endphp
<div class="kitchen me" x-data="{ open(id) { document.getElementById(id).showModal() } }">
    <section data-ground="dark" class="wall me-top">
        <div class="guest-wrap relative empty:hidden"><x-flash /></div>
        <div class="guest-wrap me-hello">
            <x-avatar :character="$me" :letter="$letter" class="me-photo" />
            <div class="min-w-0">
                <h1>{{ $user->name }}</h1>
                <p>{{ $user->email }}</p>
                <button type="button" class="me-button" @click="open('photo')"><x-icon d="M4 8h3l2-3h6l2 3h3v11H4zM12 16.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z" />Ganti foto profil</button>
            </div>
            <x-kitchen.window-sill class="me-sill" />
        </div>
        <div data-ground="theme" class="me-board"></div>
    </section>

    <div data-ground="theme" class="guest-wrap me-below">
        <div>
            <section aria-labelledby="yours-title">
                <h2 id="yours-title">Resep dan dapurmu</h2>
                <ul class="me-list is-wide">
                    @foreach([
                        ['Riwayat resep', $stats['recipes'] . ' resep', route('recipes.index'), 'pot'],
                        ['Resep tersimpan', $stats['saved'] . ' resep', route('recipes.saved'), 'book'],
                        ['Stok dapur', $stats['pantry'] . ' bahan', route('pantry.index'), 'stock'],
                    ] as [$name, $now, $url, $art])
                        <li>
                            <span class="me-art">
                                @if($art === 'pot')<x-dish-art :dish="['vessel' => 'panci', 'foods' => ['telur', 'sawi', 'tomat']]" />@elseif($art === 'book')<x-kitchen.book class="max-w-[46px]" />@else<x-food.wadah class="max-w-[64px]" />@endif
                            </span>
                            <div><b>{{ $name }}</b><small>{{ $now }}</small></div>
                            <a href="{{ $url }}" class="me-do" aria-label="Lihat {{ mb_strtolower($name) }}">Lihat</a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="me-help">
                <x-drawing viewBox="0 0 96 116" stroke="6"><path d="M14 14C14 8 18 4 24 4H86V96H24C18 96 14 100 14 106Z" fill="#E1391A"/><path d="M14 106C14 100 18 96 24 96H86V112H24C18 112 14 110 14 106Z" fill="#FFF6E6"/><path d="M42 40C42 26 66 26 66 40 66 50 54 50 54 60M54 74V75" stroke="#FFF6E6" stroke-width="8"/></x-drawing>
                <div>
                    <h2>Baru pertama memakai FoodCycle?</h2>
                    <p>Ada panduan bergambar, langkah demi langkah.</p>
                    <button type="button" class="me-button is-dark" @click="$store.app.openDemo = true">Lihat cara pakai</button>
                </div>
            </section>
        </div>

        <section aria-labelledby="account-title">
            <h2 id="account-title">Pengaturan akun</h2>
            <ul class="me-list">
                @if(!$user->hasVerifiedEmail())
                    <li>
                        <span class="me-art"><x-drawing viewBox="0 0 120 100" stroke="6"><path d="M10 24H102V88H10Z" fill="#fff"/><path d="M10 26 56 62 102 26"/><circle cx="100" cy="24" r="15" fill="#E1391A"/></x-drawing></span>
                        <div><b>Email belum diverifikasi</b><small>Perlu kalau nanti lupa kata sandi</small></div>
                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <button type="submit" class="me-do is-full" aria-label="Kirim tautan verifikasi ke emailku">Verifikasi</button>
                        </form>
                    </li>
                @endif
                <li>
                    <span class="me-art"><x-drawing viewBox="0 0 120 100" stroke="6"><rect x="8" y="14" width="104" height="74" rx="9" fill="#fff"/><path d="M8 32V23c0-5 4-9 9-9h86c5 0 9 4 9 9v9Z" fill="#1F6FE0"/><circle cx="38" cy="54" r="9" fill="#FFB224"/><path d="M22 77c2-10 9-13 16-13s14 3 16 13Z" fill="#FFB224"/><path d="M69 52H97M69 67H89"/></x-drawing></span>
                    <div><b>Nama dan email</b><small>{{ $user->name }}, {{ $user->email }}</small></div>
                    <button type="button" class="me-do" @click="open('identity')" aria-label="Ubah nama dan email">Ubah</button>
                </li>
                <li>
                    <span class="me-art"><x-drawing viewBox="0 0 92 112" stroke="6" class="max-w-[42px]"><path d="M24 52V32a22 22 0 0 1 44 0V52" stroke-width="18"/><path d="M24 52V32a22 22 0 0 1 44 0V52" stroke="#C6DCF4" stroke-width="7"/><rect x="8" y="48" width="76" height="56" rx="10" fill="#FFB224"/><path d="M46 70V82" stroke-width="11"/></x-drawing></span>
                    <div><b>Kata sandi</b><small>{{ $user->hasPassword() ? 'Dipakai saat masuk ke FoodCycle' : 'Belum ada, kamu masuk dengan Google' }}</small></div>
                    <button type="button" class="me-do" @click="open('password-window')" aria-label="{{ $user->hasPassword() ? 'Ganti' : 'Buat' }} kata sandi">{{ $user->hasPassword() ? 'Ganti' : 'Buat' }}</button>
                </li>
                <li>
                    <span class="me-art"><x-kitchen.crock class="max-w-[36px]" /></span>
                    <div><b>Alat dapur</b><small>{{ $toolText }}</small></div>
                    <button type="button" class="me-do" @click="$store.app.showPrefsModal = true" aria-label="Ubah alat dapur">Ubah</button>
                </li>
                <li>
                    <span class="me-art"><x-diet.halal /></span>
                    <div><b>Pola makan</b><small>{{ $dietText }}</small></div>
                    <button type="button" class="me-do" @click="$store.app.showPrefsModal = true; $nextTick(() => document.getElementById('setup-diets').scrollIntoView())" aria-label="Ubah pola makan">Ubah</button>
                </li>
                <li class="is-choice">
                    <span class="me-art"><x-window-view sky="light" class="dark:hidden" /><x-window-view sky="dark" class="hidden dark:block" /></span>
                    <div><b id="light-title">Warna tampilan</b><small>Pilih yang nyaman di mata</small></div>
                    <div class="me-choice" role="group" aria-labelledby="light-title">
                        @foreach(['light' => 'Terang', 'dark' => 'Gelap', 'system' => 'Otomatis'] as $theme => $label)
                            <button type="button" @click="$store.app.setTheme('{{ $theme }}')" aria-pressed="false" :aria-pressed="$store.app.theme === '{{ $theme }}' ? 'true' : 'false'">{{ $label }}</button>
                        @endforeach
                    </div>
                </li>
            </ul>
            <div class="me-leave">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="me-button is-line"><x-icon d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9" />Keluar dari akun</button>
                </form>
                <button type="button" class="me-delete" @click="open('delete')">Hapus akun</button>
            </div>
        </section>
    </div>

    <x-kitchen-footer data-ground="theme" />

    <x-window id="photo" title="Pilih foto profil" class="is-wide">
        <form method="POST" action="{{ route('profile.character') }}" class="me-form">
            @csrf @method('PATCH')
            <p>Ketuk salah satu gambar yang kamu suka.</p>
            <div class="me-faces">
                @foreach(Character::ALL as $key => $who)
                    <label><input type="radio" name="character" value="{{ $key }}" @checked($key === $me)><x-avatar :character="$key" />{{ $who['name'] }}</label>
                @endforeach
                <label><input type="radio" name="character" value="{{ Character::LETTER }}" @checked($me === Character::LETTER)><x-avatar :character="Character::LETTER" :letter="$letter" />Huruf {{ $letter }}</label>
            </div>
            <button type="submit" class="btn-sun me-send">Simpan foto</button>
        </form>
    </x-window>

    <x-window id="identity" title="Nama dan email" :open="$wrong('name', 'email')">
        <form action="{{ route('profile.update') }}" method="POST" class="me-form">
            @csrf
            <div>
                <label for="name" class="cook-label">Nama</label>
                <input id="name" name="name" type="text" required maxlength="255" autocomplete="name" value="{{ old('name', $user->name) }}" class="cook-input" autofocus>
                @error('name')<p class="cook-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="cook-label">Email</label>
                <input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email', $user->email) }}" class="cook-input">
                @error('email')<p class="cook-error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-sun me-send">Simpan</button>
        </form>
    </x-window>

    <x-window id="password-window" :title="$user->hasPassword() ? 'Ganti kata sandi' : 'Buat kata sandi'" :open="$wrong('current_password', 'password')">
        <form action="{{ route('profile.password') }}" method="POST" class="me-form" x-data="{ seen: false }" @reset="seen = false">
            @csrf
            @if($user->hasPassword())
                <div>
                    <label for="current_password" class="cook-label">Kata sandi yang sekarang</label>
                    <input id="current_password" name="current_password" type="password" :type="seen ? 'text' : 'password'" required autocomplete="current-password" class="cook-input" autofocus>
                    @error('current_password')<p class="cook-error">{{ $message }}</p>@enderror
                </div>
            @else
                <p>Dengan kata sandi, kamu juga bisa masuk memakai email.</p>
            @endif
            <div>
                <label for="password" class="cook-label">Kata sandi baru, minimal 6 huruf atau angka</label>
                <input id="password" name="password" type="password" :type="seen ? 'text' : 'password'" required minlength="6" autocomplete="new-password" class="cook-input">
                @error('password')<p class="cook-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="cook-label">Ulangi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" :type="seen ? 'text' : 'password'" required autocomplete="new-password" class="cook-input">
            </div>
            <label class="me-tick"><input type="checkbox" x-model="seen">Tampilkan kata sandi</label>
            <button type="submit" class="btn-sun me-send">Simpan kata sandi</button>
        </form>
    </x-window>

    <x-window id="delete" title="Hapus akun?" :open="$wrong('delete_password', 'delete_confirm')">
        <form method="POST" action="{{ route('profile.destroy') }}" class="me-form">
            @csrf @method('DELETE')
            <p>Semua resep, foto, stok dapur, dan menu mingguanmu ikut terhapus dan tidak bisa dikembalikan.</p>
            @if($user->hasPassword())
                <div>
                    <label for="delete_password" class="cook-label">Kata sandimu</label>
                    <input id="delete_password" name="delete_password" type="password" required autocomplete="current-password" class="cook-input">
                    @error('delete_password')<p class="cook-error">{{ $message }}</p>@enderror
                </div>
            @endif
            <div>
                <label for="delete_confirm" class="cook-label">Ketik HAPUS dengan huruf besar</label>
                <input id="delete_confirm" name="delete_confirm" type="text" required autocomplete="off" autocapitalize="characters" class="cook-input">
                @error('delete_confirm')<p class="cook-error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="me-send is-danger">Hapus akun selamanya</button>
        </form>
    </x-window>
</div>
@endsection
