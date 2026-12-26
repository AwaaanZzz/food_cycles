@props(['page', 'last'])

{{-- Right-hand page of the guide (components/guide-book) --}}
<div class="book-text" :inert="page !== {{ $page }}">
    @switch($page)
        @case(0)
            <h2>Catat isi dapurmu</h2>
            <p>Masukkan bahan yang kamu punya beserta tanggalnya. Yang hampir habis masanya akan diingatkan supaya dimasak duluan.</p>
            <a href="{{ route('pantry.index') }}" class="recipe-button">Buka Stok dapur</a>
            @break
        @case(1)
            <h2>Pilih cara masaknya</h2>
            <ul>
                @foreach(['bahan' => ['Dari bahan', 'Ketuk yang ada di dapur.'], 'anggaran' => ['Dari anggaran', 'Tulis batas belanjanya.'], 'foto' => ['Dari foto', 'Kirim foto makanan yang mau kamu tiru.']] as $way => [$label, $text])
                    <li><a href="{{ route('dashboard', ['cara' => $way]) }}"><b>{{ $label }}</b>{{ $text }}</a></li>
                @endforeach
            </ul>
            @break
        @case(2)
            <h2>Masak sambil dicentang</h2>
            <p>Resepnya dibaca satu langkah setiap kali. Bahan yang belum ada di dapur otomatis jadi daftar belanja, lengkap dengan perkiraan harganya.</p>
            <p>Kalau enak, simpan atau bagikan ke Komunitas.</p>
            <a href="{{ route('recipes.index') }}" class="recipe-button">Lihat resepmu</a>
            @break
        @case(3)
            <h2>Rencanakan seminggu</h2>
            <p>Tulis anggarannya, lalu tujuh hari terisi sekaligus. Belanjaan yang sudah dibeli bisa langsung masuk ke Stok dapur.</p>
            <a href="{{ route('meal-plans.index') }}" class="recipe-button">Buka Menu mingguan</a>
            @break
    @endswitch
    <div class="book-foot">
        @if($page)<button type="button" class="kitchen-link min-h-11 text-base!" @click="go({{ $page - 1 }})">Kembali</button>@else<span></span>@endif
        @if($page < $last)
            <button type="button" class="btn-sun h-[50px] rounded-lg! px-6!" @click="go({{ $page + 1 }})">Lanjut</button>
        @else
            <button type="button" class="btn-sun h-[50px] rounded-lg! px-6!" @click="$root.close()">Mulai masak</button>
        @endif
    </div>
</div>
