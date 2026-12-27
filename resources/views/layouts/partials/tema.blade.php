{{--
    Tema bersama GPI Papua: situs publik, halaman masuk, panel admin, dan formulir warga.
    Satu keluarga huruf (Archivo) dan satu palet situs: merah, biru tua, hitam, merah muda, putih.
    Kain dan garis .stola memakai SATU warna liturgis yang sedang berlaku; keenam warna tidak pernah dijejerkan.
    Nama warna Tailwind sengaja dipetakan ke palet ini agar semua halaman seragam tanpa mengubah kelasnya.
    Gaya utama (Tailwind) ada di resources/aset/gpi.css dan disertakan di akhir <head> lewat layouts.partials.gaya-utama.
--}}
<link rel="preload" href="{{ asset('aset/huruf/archivo-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
<link href="{{ \App\Support\Aset::url('css/huruf.css') }}" rel="stylesheet">

<script defer src="{{ asset('aset/js/alpine-3.14.1.min.js') }}"></script>
<style>
    [x-cloak] { display: none !important; }
    svg.lucide { stroke-width: 2; }
    /* Ukuran bawaan ikon mengikuti teks; kelas w-/h- pada ikon tetap berlaku. */
    :where(svg.lucide) { width: 1.1em; height: 1.1em; flex-shrink: 0; vertical-align: -0.15em; display: inline-block; }

    /* Garis stola: penanda identitas di pembuka beranda, halaman masuk, dan menu admin. */
    .stola { background: linear-gradient(90deg, #d9b24a 0 2px, {{ \App\Support\Tema::LITURGIS[\App\Support\Tema::warnaLiturgis()][1] }} 2px calc(100% - 2px), #d9b24a calc(100% - 2px)); }

    /* Pilihan pencarian (Select2) mengikuti gaya isian. */
    .select2-container--default .select2-selection--single { border-color: #bcc1cc !important; border-radius: 3px !important; }

    #sidebar-nav { scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, .3) transparent; }
    @media (prefers-reduced-motion: reduce) { *, *::before, *::after { transition-duration: .01ms !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; } }
    @media print {
        #sidebar, header, footer, .no-print { display: none !important; }
        main { padding: 0 !important; max-width: none !important; }
        .lg\:pl-64 { padding-left: 0 !important; }
    }
</style>
