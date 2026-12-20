@extends('layouts.publik')

@section('title', 'Unduh Aplikasi SIM GPI Papua v'.$versi)
@section('deskripsi', 'Aplikasi resmi Sistem Informasi Manajemen GPI Papua untuk Android dan Windows.')

@section('content')
<section class="pt-36 pb-14 text-white" style="background: var(--biru)">
    <div class="wadah flex flex-col md:flex-row md:items-center gap-8">
        <img src="{{ asset('aplikasi/ikon-192.png') }}" alt="Ikon SIM GPI Papua" class="w-24 h-24 rounded-3xl bg-white p-2 shadow-lg">
        <div>
            <h1 class="judul-seksi">Aplikasi SIM GPI Papua</h1>
            <p class="mt-3 max-w-2xl text-[17px] text-white/75">Versi <b class="text-white">{{ $versi }}</b>. Semua menu sistem informasi sesuai hak akses akun Anda, langsung dari ponsel atau komputer, tanpa mengetik alamat situs.</p>
        </div>
    </div>
</section>

<section class="py-14 md:py-16" x-data="{ perangkat: /android/i.test(navigator.userAgent) ? 'android' : (/iphone|ipad|ipod/i.test(navigator.userAgent) ? 'ios' : (/windows/i.test(navigator.userAgent) ? 'windows' : '')) }">
    <div class="wadah">
        @if($dipakai)
            <div class="mb-8 rounded-2xl border p-5 text-[15px]" style="border-color: var(--garis); background: var(--lembut)">
                Anda sedang memakai aplikasi {{ ucfirst($dipakai[0]) }} v{{ $dipakai[1] }}.
                @if(version_compare($dipakai[1], $versi, '<')) <b>Silakan unduh versi {{ $versi }} di bawah ini.</b> @else Ini versi terbaru. @endif
            </div>
        @endif

        <div class="grid gap-6 md:grid-cols-2">
            @foreach(['android' => ['Android', 'smartphone', 'Khusus pendataan · Android 5.0 ke atas'], 'windows' => ['Windows', 'monitor', 'Versi lengkap · Windows 10 / 11 (64-bit)']] as $p => [$judul, $ikon, $syarat])
                @php $b = $berkas[$p]; @endphp
                <div class="rounded-3xl border-2 p-7 flex flex-col transition-colors" :class="perangkat === '{{ $p }}' ? 'border-[color:var(--merah)]' : 'border-[color:var(--garis)]'">
                    <div class="flex items-center gap-3">
                        <span class="grid place-items-center w-12 h-12 rounded-2xl text-white" style="background: var(--biru)"><i data-lucide="{{ $ikon }}" class="w-6 h-6"></i></span>
                        <div>
                            <h2 class="text-xl font-bold">{{ $judul }}</h2>
                            <p class="text-sm" style="color: var(--abu)">{{ $syarat }}</p>
                        </div>
                        <span x-show="perangkat === '{{ $p }}'" x-cloak class="ml-auto whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold text-white" style="background: var(--merah)">Perangkat Anda</span>
                    </div>

                    @if($b['ada'])
                        <a href="{{ $b['url'] }}" download class="tombol tombol-isi justify-center mt-6 !h-12 text-[16px]">
                            <i data-lucide="download" class="w-5 h-5"></i> Unduh untuk {{ $judul }}
                        </a>
                        <p class="mt-2 text-center text-sm" style="color: var(--abu)">{{ $b['nama'] }} · {{ $b['ukuran'] }}</p>
                    @else
                        <p class="mt-6 rounded-xl p-4 text-sm" style="background: var(--lembut)">Berkas sedang disiapkan. Silakan coba lagi nanti.</p>
                    @endif

                    <details class="mt-6 text-[15px]">
                        <summary class="cursor-pointer font-semibold">Cara memasang</summary>
                        @if($p === 'android')
                            <ol class="mt-3 list-decimal pl-5 space-y-1.5" style="color: var(--abu)">
                                <li>Ketuk tombol unduh, lalu buka berkas <b>{{ $b['nama'] }}</b> dari notifikasi atau folder Unduhan.</li>
                                <li>Bila muncul peringatan, pilih <b>Setelan → Izinkan dari sumber ini</b>, lalu kembali dan ketuk <b>Instal</b>.</li>
                                <li>Buka <b>SIM GPI Papua</b> dari layar utama dan masuk dengan akun Anda. Login tersimpan.</li>
                                <li>Aplikasi memakai Google Chrome yang sudah ada di ponsel, jadi ukurannya kecil dan selalu menampilkan data terbaru.</li>
                                <li>Buka <b>Pindai KK</b> dan <b>Pindai KTP</b> sekali saat ada Wi-Fi; setelah itu pindai tetap jalan saat sinyal hilang.</li>
                            </ol>
                        @else
                            <ol class="mt-3 list-decimal pl-5 space-y-1.5" style="color: var(--abu)">
                                <li>Klik tombol unduh, lalu jalankan <b>{{ $b['nama'] }}</b>. Tidak perlu instalasi; boleh dipindah ke Desktop.</li>
                                <li>Bila Windows menampilkan "Windows protected your PC", klik <b>More info → Run anyway</b> (aplikasi belum memakai sertifikat berbayar).</li>
                                <li>Masuk dengan akun Anda. Login tersimpan; cetak dengan <b>Ctrl+P</b>, layar penuh dengan <b>F11</b>.</li>
                                <li>Aplikasi memberi tahu sendiri bila ada versi baru.</li>
                            </ol>
                        @endif
                    </details>
                </div>
            @endforeach
        </div>

        <div class="mt-6 rounded-2xl border p-5 text-[15px]" style="border-color: var(--garis)" :class="perangkat === 'ios' ? 'border-[color:var(--merah)]' : ''">
            <b>iPhone / iPad:</b> buka <a href="{{ route('login') }}" class="underline">{{ parse_url(url('/'), PHP_URL_HOST) }}</a> di Safari, ketuk tombol <b>Bagikan</b>, lalu <b>Tambah ke Layar Utama</b>. Ikon SIM GPI Papua akan muncul seperti aplikasi.
        </div>

        <div class="mt-12 grid gap-8 md:grid-cols-3 text-[15px]">
            <div>
                <h3 class="font-bold text-lg">Isi aplikasi</h3>
                <p class="mt-2" style="color: var(--abu)"><b>Android</b> khusus pendataan: sensus lengkap (link WhatsApp, tandai sudah benar, antrean verifikasi), pindai KK/KTP, anggota jemaat, dan berita. <b>Windows</b> sama dengan situs lengkap. Menu selalu menyesuaikan hak akses akun.</p>
            </div>
            <div>
                <h3 class="font-bold text-lg">Khusus di aplikasi</h3>
                <p class="mt-2" style="color: var(--abu)">Ikon di layar utama/Desktop, login tersimpan, kamera untuk <b>pindai KK & KTP</b>, tetap bisa menyimpan data saat <b>sinyal lemah</b> (dikirim otomatis), tautan WhatsApp langsung terbuka.</p>
            </div>
            <div>
                <h3 class="font-bold text-lg">Versi {{ $versi }}</h3>
                <p class="mt-2" style="color: var(--abu)">{{ $catatan ?: 'Pembaruan terbaru SIM GPI Papua.' }}</p>
            </div>
        </div>
    </div>
</section>
@endsection
