{{-- Gaya sidebar panel admin dan latar halamannya (lihat layouts.partials.sidebar). --}}
<script>try { if (localStorage.getItem('menu-ciut')) document.documentElement.dataset.menu = 'ciut'; } catch (e) {}</script>
<style>
    :root { --sb-sela: .875rem; --sb-lebar: 17.5rem; --latar: #edf0f6; --sudut: 14px; --sudut-kecil: 8px; --sudut-mini: 6px; --sorot: inset 2px 2px 5px rgba(20, 48, 110, .16), inset -2px -2px 5px #fff; }
    html[data-menu='ciut'] { --sb-lebar: 5.25rem; }
    @media screen { html, body, #kepala-halaman { background: var(--latar); } }
    #sidebar { position: fixed; z-index: 50; top: var(--sb-sela); bottom: var(--sb-sela); left: var(--sb-sela); width: min(18rem, calc(100vw - 3rem)); display: flex; flex-direction: column; overflow: hidden; border-radius: 20px; background: #f3f5fa; color: #434956; font-size: .875rem; box-shadow: 0 10px 32px rgba(10, 25, 59, .3); transform: translateX(calc(-100% - 2.5rem)); visibility: hidden; transition: transform .22s ease, width .22s ease, visibility .22s; }
    #sidebar.terbuka { transform: none; visibility: visible; }
    #sidebar :is(i[data-lucide], svg.lucide) { width: 1.1875rem; height: 1.1875rem; flex: none; stroke-width: 1.5; color: #565d6b; }

    .sb-kepala { position: relative; flex: none; display: flex; align-items: flex-start; gap: .5rem; padding: 1.125rem .625rem 3.375rem 1.6875rem; }
    .sb-merek { position: relative; z-index: 2; flex: 1; min-width: 0; display: flex; align-items: flex-start; gap: 1rem; }
    .sb-merek img { width: 2.625rem; height: 2.625rem; flex: none; object-fit: contain; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .45); }
    .sb-merek span { min-width: 0; padding-top: .25rem; line-height: 1.25; }
    .sb-merek :is(strong, small) { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
    .sb-merek strong, .sb-kelompok, .sb-judul { font-family: Marcellus, 'Times New Roman', serif; font-weight: 400; color: #14306e; }
    .sb-merek strong { font-size: 1.0625rem; line-height: 1.2; }
    .sb-merek small { font-size: .75rem; }
    .sb-tombol { position: relative; z-index: 2; flex: none; width: 2.125rem; height: 2.125rem; margin-top: .25rem; display: grid; place-items: center; border-radius: 10px; }
    .sb-tombol:hover, .sb-menu:hover { box-shadow: var(--sorot); }

    #sidebar-nav { flex: 1; overflow-y: auto; overflow-x: hidden; padding: .125rem .625rem 1.125rem; scrollbar-width: thin; scrollbar-color: #d5dae5 transparent; }
    #sidebar-nav hr { margin: .5rem; border-color: #d5dae5; }
    .sb-menu { width: 100%; min-height: 2.5rem; display: flex; align-items: center; gap: .6875rem; padding: .125rem .6875rem; border-radius: 8px; text-align: left; transition: box-shadow .15s, background-color .15s; }
    .sb-menu:focus-visible { outline-offset: -2px; }
    .sb-nama { flex: 1; min-width: 0; line-height: 1.25; }
    .sb-kelompok { font-size: 1rem; }
    .sb-menu[aria-current] { background: #14306e; color: #fff; font-weight: 600; box-shadow: none; }
    #sidebar .sb-menu[aria-current] :is(i, svg) { color: #fff; }
    #sidebar .sb-panah { width: 1rem; height: 1rem; transition: transform .18s; }
    .sb-kelompok[aria-expanded='true'] .sb-panah { transform: rotate(180deg); }
    .sb-angka { flex: none; min-width: 1.3125rem; height: 1.25rem; padding: 0 .375rem; display: grid; place-items: center; border-radius: 10px; background: #c8102e; color: #fff; font: 600 .71875rem Archivo, Arial, sans-serif; }
    .sb-isi { margin: .125rem 0 .5rem 1.1875rem; padding-left: .3125rem; border-left: 1px solid #d5dae5; }
    .sb-isi[hidden], .sb-judul { display: none; }
    .sb-isi .sb-menu { min-height: 2.25rem; gap: .5625rem; padding-inline: .5625rem; }
    #sidebar .sb-isi :is(i, svg) { width: 1.0625rem; height: 1.0625rem; }
    .sb-catatan { margin: 1rem .6875rem 0; padding-top: 1rem; border-top: 1px solid #d5dae5; font-size: .75rem; line-height: 1.6; }
    .sb-catatan a { display: block; margin-top: .5rem; font-weight: 600; color: #14306e; text-decoration: underline; text-underline-offset: 4px; }
    #sb-ciut { display: none; }

    @media (min-width: 1024px) {
        #sidebar { width: var(--sb-lebar); transform: none; visibility: visible; box-shadow: 6px 8px 20px rgba(20, 48, 110, .16), -5px -5px 14px rgba(255, 255, 255, .95); }
        #konten { padding-left: calc(var(--sb-lebar) + var(--sb-sela)); transition: padding .22s ease; }
        #sb-ciut { display: grid; } .sb-tutup { display: none; }
        .sb-kelompok[aria-expanded='true'] .sb-angka { display: none; }

        html[data-menu='ciut'] .sb-kepala { flex-direction: column; align-items: center; gap: 3.375rem; padding: 1.125rem 0 .5rem; }
        html[data-menu='ciut'] .sb-merek { flex: none; }
        html[data-menu='ciut'] .sb-merek span, html[data-menu='ciut'] .sb-panah, html[data-menu='ciut'] .sb-catatan { display: none; }
        html[data-menu='ciut'] .sb-tombol { margin: 0; }
        html[data-menu='ciut'] #sidebar-nav { scrollbar-width: none; }
        html[data-menu='ciut'] #sidebar-nav > .sb-menu, html[data-menu='ciut'] #sidebar-nav > div:not(.sb-isi) .sb-menu { position: relative; justify-content: center; min-height: 2.625rem; margin-bottom: .1875rem; padding: 0; }
        html[data-menu='ciut'] #sidebar-nav > .sb-menu .sb-nama, html[data-menu='ciut'] #sidebar-nav > div:not(.sb-isi) .sb-nama { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
        html[data-menu='ciut'] .sb-kelompok .sb-angka { display: grid; position: absolute; top: .1875rem; right: .375rem; min-width: 1.0625rem; height: 1.0625rem; padding: 0 .25rem; font-size: .65625rem; }
        html[data-menu='ciut'] .sb-kelompok[aria-expanded='true'] { box-shadow: var(--sorot); }
        html[data-menu='ciut'] .sb-dipakai { background: #14306e; }
        html[data-menu='ciut'] #sidebar .sb-dipakai > :is(i, svg) { color: #fff; }
        /* Daftar menu di samping ikon kelompok */
        html[data-menu='ciut'] .sb-isi { position: fixed; z-index: 60; left: calc(var(--sb-lebar) + var(--sb-sela) + .625rem); width: 16rem; max-height: calc(100vh - 1.5rem); overflow-y: auto; margin: 0; padding: .75rem .625rem; border: 1px solid #d5dae5; border-radius: 16px; background: #f3f5fa; box-shadow: 0 10px 32px rgba(10, 25, 59, .24); }
        html[data-menu='ciut'] .sb-judul { display: block; padding: .125rem .625rem .5rem; font-size: 1.0625rem; }
    }

    /* Isi halaman sekeluarga dengan sidebar: kartu membulat berbayang tipis, judul kartu Marcellus, abu-abu kebiruan. */
    #konten :is(.card, .bg-white.rounded-2xl.border, .bg-white.rounded-xl.border) { border-color: #dde2ec; border-left-width: 1px; }
    @media screen { #konten :is(.card, main .bg-white.rounded-2xl) { box-shadow: 3px 5px 16px rgba(20, 48, 110, .07); } }
    #konten .card > :first-child { border-top-left-radius: inherit; border-top-right-radius: inherit; }
    #konten .card > :last-child { border-bottom-left-radius: inherit; border-bottom-right-radius: inherit; }
    #konten .card .card { box-shadow: none; }
    #konten .card-title { font-family: Marcellus, 'Times New Roman', serif; font-weight: 400; font-size: 1.125rem; color: #14306e; }
    #konten .bg-slate-50 { background-color: #f6f8fc; }
    #konten .bg-slate-100 { background-color: #edf1f8; }
    #konten .alert { border-left-width: 1px; }
    @media print { #konten { padding-left: 0 !important; transition: none !important; } }
</style>
