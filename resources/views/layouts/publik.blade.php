<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $namaSitus = $setting->site_name ?? 'Sinode GPI Papua';
        $logo = ($setting->logo_path ?? null) && Storage::disk('public')->exists($setting->logo_path) ? Storage::url($setting->logo_path) : asset('aplikasi/ikon-192.png');
        $diBeranda = request()->routeIs('home');
        $tautan = fn ($id) => $diBeranda ? '#'.$id : route('home').'#'.$id;
        // Tema musiman (Panel Tampilan). Admin situs bisa melihat pratinjau: ?pratinjau_tema=natal
        $pratinjauTema = auth()->check() && \App\Support\Akses::boleh('web') ? request('pratinjau_tema') : null;
        $temaMusim = \App\Support\Tema::aktif(null, is_string($pratinjauTema) ? $pratinjauTema : null);
    @endphp
    <title>@yield('title', $namaSitus)</title>
    <meta name="description" content="@yield('deskripsi', $setting->site_tagline ?? 'Gereja Protestan Indonesia di Papua')">
    <meta name="theme-color" content="#c8102e">
    <link rel="manifest" href="/manifest.json">
    @if($logo)<link rel="icon" href="{{ $logo }}">@endif
    @include('layouts.partials.tema')
    <style>
        /* Situs publik: foto kegiatan gereja sebagai pembuka, bidang biru tua, dan merah hanya untuk tindakan. Huruf Archivo. */
        :root {
            --putih: #ffffff;
            --tinta: #14161d;
            --abu: #565d6b;
            --garis: #dfe2e9;
            --lembut: #f3f5f9;
            --merah: #c8102e;
            --merah-tua: #900c22;
            --biru: #14306e;
            --biru-muda: #23479a;
            --pink: #f6bfce;
        }
        body.publik { background: var(--putih); color: var(--tinta); font-size: 17px; line-height: 1.65; overflow-x: clip; }
        .publik main { overflow-x: clip; }   /* isi yang menunggu bergeser dari kanan tidak melebarkan halaman */
        .publik .huruf-judul, .publik .judul-seksi { font-family: Archivo, system-ui, sans-serif; font-stretch: 88%; font-weight: 700; letter-spacing: -.018em; line-height: 1.12; text-wrap: balance; }
        .publik .judul-seksi { font-size: clamp(30px, 3.7vw, 48px); line-height: 1.08; }
        .publik .wadah { max-width: 1240px; margin-inline: auto; padding-inline: max(4vw, 20px); }
        .publik .teks-lead { font-size: 18px; line-height: 1.7; color: var(--abu); max-width: 62ch; }
        .publik .tombol { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 46px; padding-inline: 1.4rem; border-radius: 6px; font-weight: 600; font-size: 16px; transition: background-color .35s ease, border-color .35s ease, color .35s ease; }
        .publik .tombol-isi { background: var(--merah); color: #fff; }
        .publik .tombol-isi:hover { background: var(--merah-tua); }
        .publik .tombol-terang { background: #fff; color: var(--tinta); }
        .publik .tombol-terang:hover { background: #dfe6f4; }
        .publik .tombol-garis { border: 1px solid #aab1bf; color: var(--tinta); }
        .publik .tombol-garis:hover { border-color: var(--tinta); }
        .publik .tautan { font-weight: 600; color: var(--biru); text-decoration: underline; text-decoration-thickness: 1px; text-underline-offset: 6px; text-decoration-color: rgba(20, 48, 110, .35); transition: text-decoration-color .35s ease; }
        .publik .tautan:hover { text-decoration-color: currentColor; }
        .publik .tautan-judul { background: linear-gradient(currentColor, currentColor) 0 100% / 0 2px no-repeat; transition: background-size .6s cubic-bezier(.3, 0, .1, 1); }
        .publik :is(article, li):hover .tautan-judul, .publik .tautan-judul:focus-visible { background-size: 100% 2px; }
        .publik .bingkai { position: relative; display: block; overflow: hidden; aspect-ratio: 16 / 9; border-radius: 8px; background: var(--biru); }
        .publik .bingkai img { width: 100%; height: 100%; object-fit: cover; transition: scale 1.2s cubic-bezier(.2, .6, .2, 1), opacity .9s ease; }
        @media (hover: hover) and (prefers-reduced-motion: no-preference) { .publik :is(article, li):hover > .bingkai img { scale: 1.035; } }
        .publik .input { font-size: 16px; min-height: 46px; border-radius: 6px; }
        .publik .label { font-size: 15px; color: var(--tinta); }

        body.publik > header { background: #fff; color: var(--tinta); box-shadow: 0 1px 0 var(--garis); }
        .publik .tautan-nav { margin-inline: .8rem; padding-block: .4rem; font-size: 15.5px; font-weight: 500; background: linear-gradient(currentColor, currentColor) 100% 100% / 0 1px no-repeat; transition: background-size .5s cubic-bezier(.3, 0, .1, 1); }
        .publik .tautan-nav:hover, .publik .tautan-nav:focus-visible, .publik .tautan-nav[aria-current] { background-position: 0 100%; background-size: 100% 1px; }

        /* Judul halaman dalam. */
        .publik .kepala-halaman { position: relative; overflow: hidden; background: var(--biru); color: #fff; padding: 144px 0 56px; }
        .publik .kepala-halaman p { margin-top: 1rem; max-width: 56ch; color: rgba(255, 255, 255, .78); font-size: 18px; }

        .publik .kepala-halaman .wadah, .publik .sapaan .wadah { position: relative; }
        .publik .sapaan { position: relative; overflow: hidden; background: var(--lembut); }
        .publik .sapaan [data-kain] { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
        @media (max-width: 1023px) { .publik .sapaan [data-kain] { opacity: .55; } }
        /* Stola kecil di sisi kanan, warna masa gerejawi yang berlaku; dibuat redup agar tidak menyaingi judul. */
        .publik .kepala-halaman [data-kain] { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; opacity: .8; }

        /* Pita tahun gerejawi: netral, hanya satu masa yang berwarna. */
        .publik .masa-kain { cursor: pointer; fill: #e3e7f0; stroke: #fff; stroke-width: 1.5; vector-effect: non-scaling-stroke; transition: fill .5s ease; }
        .publik .masa-kain.nyala { fill: var(--w); fill: color-mix(in srgb, var(--w) 78%, #fff); }

        /* Pembuka beranda: tulisan di bidang biru, foto di sampingnya. Keduanya bergeser ke samping saat berganti,
           jadi tulisan tidak pernah menutupi wajah atau keterangan di dalam foto. */
        .publik .panggung { display: grid; margin-top: 72px; background: var(--biru); color: #fff; overflow: hidden; }
        .publik .panggung-foto { position: relative; overflow: hidden; aspect-ratio: 4 / 3; background: #0f2453; }
        .publik .panggung-foto > a { position: absolute; inset: 0; overflow: hidden; visibility: hidden; }
        .publik .panggung-foto > .aktif { visibility: visible; }
        .publik .panggung-foto img { width: 100%; height: 100%; object-fit: cover; }
        .publik .panggung-isi { position: relative; display: flex; flex-direction: column; min-width: 0; padding: 32px max(4vw, 20px) 26px; }
        .publik .panggung-teks { display: grid; flex: 1; align-items: center; }
        .publik .panggung-teks > * { grid-area: 1 / 1; min-width: 0; visibility: hidden; }
        .publik .panggung-teks > .aktif { visibility: visible; }
        @media (min-width: 1024px) {
            .publik .panggung { grid-template-columns: minmax(0, 6fr) minmax(0, 7fr); height: clamp(540px, calc(100svh - 108px), 780px); }
            .publik .panggung-foto { order: 2; aspect-ratio: auto; }
            .publik .panggung-isi { padding: 48px 56px 34px calc(max(0px, (100vw - 1240px) / 2) + max(4vw, 20px)); }
        }
        .publik .bilah { display: block; height: 2px; background: rgba(255, 255, 255, .3); overflow: hidden; }
        .publik .bilah > span { display: block; height: 100%; background: #fff; scale: 0 1; transform-origin: 0 50%; }
        .publik [aria-current="true"] .bilah > span { scale: 1 1; }
        @keyframes isi { from { scale: 0 1; } to { scale: 1 1; } }
        .gerak [aria-current="true"] .bilah > span { animation: isi 7.5s linear both; }
        .gerak .jeda .bilah > span { animation-play-state: paused; }

        /* Peta Tanah Papua: satu warna, wilayah klasis menyala saat ditunjuk di peta atau di daftar. */
        .publik .peta-papua .daratan { fill: #d3dae8; stroke: #d3dae8; stroke-width: 1.5; stroke-linejoin: round; }
        .publik .peta-papua .wilayah { fill: #7f94bf; stroke: #f3f5f9; stroke-width: 1.5; stroke-linejoin: round; }
        .publik .peta-papua .titik { fill: var(--biru); stroke: #fff; stroke-width: 3; }
        .publik .peta-papua g { cursor: pointer; }
        .publik .peta-papua :is(.wilayah, .titik) { transition: fill .45s ease, r .45s cubic-bezier(.16, 1, .3, 1); }
        .publik .peta-papua .nyala .wilayah { fill: var(--biru); }
        .publik .peta-papua .nyala .titik { fill: var(--merah); r: 13px; }
        .publik .daftar-klasis li { position: relative; cursor: default; }
        .publik .daftar-klasis li::before { content: ""; position: absolute; inset: 0 auto -1px 0; width: 3px; background: var(--merah); scale: 1 0; transition: scale .5s cubic-bezier(.16, 1, .3, 1); }
        .publik .daftar-klasis li.nyala::before { scale: 1 1; }
        .publik .daftar-klasis li > * { transition: translate .6s cubic-bezier(.16, 1, .3, 1); }
        .publik .daftar-klasis li.nyala > :first-child { translate: 18px 0; }

        /* Artikel: satu kolom baca yang sejajar. */
        .publik .artikel { max-width: 860px; margin-inline: auto; padding: 128px max(4vw, 20px) 96px; }
        .publik .artikel-teks { font-size: 19px; line-height: 1.75; max-width: 68ch; overflow-wrap: anywhere; }
        .publik .artikel-teks p + p { margin-top: 1.25em; }

        #ke-atas { opacity: 0; visibility: hidden; transition: opacity .4s ease, visibility .4s; }
        #ke-atas.tampak { opacity: 1; visibility: visible; }
        .publik section[id] { scroll-margin-top: 72px; }
        @media (max-width: 767px) { .publik .kepala-halaman { padding: 116px 0 40px; } .publik .kepala-halaman [data-kain] { opacity: .5; } .publik .artikel { padding-top: 108px; } }
    </style>
    @include('layouts.partials.gerak-publik', ['bagian' => 'gaya'])
    @include('layouts.partials.tema-musiman', ['tema' => $temaMusim, 'bagian' => 'gaya'])
    @stack('styles')
    @include('layouts.partials.gaya-utama')
</head>
<body class="publik antialiased" x-data="{ menu: false }">

    <div id="offline-indicator" class="hidden fixed bottom-5 left-1/2 -translate-x-1/2 z-[100] items-center gap-2 rounded-[3px] px-5 py-2 text-sm text-white" style="background: var(--tinta)">
        Anda sedang luring
    </div>

    {{-- NAVIGASI --}}
    <header class="fixed inset-x-0 top-0 z-50">
        @include('layouts.partials.tema-musiman', ['tema' => $temaMusim, 'bagian' => 'pita'])
        <div class="wadah flex items-center justify-between h-[72px] gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0">
                @if($logo)
                    <img src="{{ $logo }}" alt="Logo {{ $namaSitus }}" class="h-11 w-11 shrink-0 object-contain rounded-full bg-white">
                @endif
                @if($temaMusim['logo'] ?? null)
                    {{-- Logo tematik (mis. logo HUT) dari Panel Tampilan, selama tema berlaku. --}}
                    <span class="h-8 w-px shrink-0 bg-current opacity-20" aria-hidden="true"></span>
                    <img src="{{ $temaMusim['logo'] }}" alt="Logo {{ $temaMusim['nama'] }}" class="logo-tematik h-10 w-auto max-w-[96px] sm:max-w-[120px] shrink-0 object-contain">
                @endif
                <span class="huruf-judul text-[20px] truncate">{{ $namaSitus }}</span>
            </a>

            <nav class="hidden lg:flex items-center" aria-label="Menu utama">
                <a href="{{ $tautan('tentang') }}" class="tautan-nav">Tentang</a>
                <a href="{{ $tautan('pelayanan') }}" class="tautan-nav">Pelayanan</a>
                <a href="{{ $tautan('wilayah') }}" class="tautan-nav">Wilayah</a>
                <a href="{{ route('struktur.publik') }}" class="tautan-nav" @if(request()->routeIs('struktur.publik')) aria-current="page" @endif>Struktur</a>
                <a href="{{ route('posts.public.index') }}" class="tautan-nav" @if(request()->routeIs('posts.public.*')) aria-current="page" @endif>Berita</a>
                <a href="{{ $tautan('kontak') }}" class="tautan-nav">Kontak</a>
                {{-- Pintu masuk sistem disimpan di dalam menu Aplikasi. --}}
                <div class="relative" x-data="{ buka: false }" @mouseenter="buka = true" @mouseleave="buka = false" @keydown.escape="buka = false" @focusout="if (! $el.contains($event.relatedTarget)) buka = false">
                    <button type="button" class="tautan-nav !mr-0" @click="buka = true" :aria-expanded="buka" aria-haspopup="true" @if(request()->routeIs('aplikasi.unduh')) aria-current="page" @endif>Aplikasi</button>
                    <div class="absolute right-0 top-full w-64 pt-4" x-show="buka" x-cloak
                         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-x-4" x-transition:enter-end="opacity-100 translate-x-0"
                         x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
                        <div class="rounded-lg border bg-white p-2 text-[16px]" style="border-color: var(--garis); box-shadow: 0 18px 40px -22px rgba(20, 48, 110, .45)">
                            <a href="{{ route('login') }}" class="block rounded px-4 py-3 font-semibold transition-colors duration-300 hover:bg-slate-100">Masuk ke sistem</a>
                            <a href="{{ route('aplikasi.unduh') }}" class="block rounded px-4 py-3 transition-colors duration-300 hover:bg-slate-100">Unduh aplikasi</a>
                        </div>
                    </div>
                </div>
            </nav>

            <button type="button" class="lg:hidden grid place-items-center w-11 h-11 -mr-2" :aria-expanded="menu" @click="menu = !menu" aria-label="Menu">
                <i data-lucide="menu" class="w-6 h-6" x-show="!menu"></i>
                <i data-lucide="x" class="w-6 h-6" x-show="menu" x-cloak></i>
            </button>
        </div>
        <div class="lg:hidden bg-white text-[color:var(--tinta)] border-t" style="border-color: var(--garis)" x-show="menu" x-cloak @click="menu = false">
            <div class="wadah py-4 flex flex-col text-[17px]">
                <a href="{{ $tautan('tentang') }}" class="py-3">Tentang</a>
                <a href="{{ $tautan('pelayanan') }}" class="py-3">Pelayanan</a>
                <a href="{{ $tautan('wilayah') }}" class="py-3">Wilayah pelayanan</a>
                <a href="{{ route('struktur.publik') }}" class="py-3">Struktur organisasi</a>
                <a href="{{ route('posts.public.index') }}" class="py-3">Berita</a>
                <a href="{{ $tautan('kontak') }}" class="py-3">Kontak</a>
                <div x-data="{ buka: false }" @click.stop>
                    <button type="button" class="flex w-full items-center justify-between py-3 text-left" @click="buka = ! buka" :aria-expanded="buka">
                        Aplikasi <i data-lucide="chevron-down" class="h-5 w-5 transition-transform duration-300" :class="buka && 'rotate-180'"></i>
                    </button>
                    <div class="flex flex-col border-l pl-4" style="border-color: var(--garis)" x-show="buka" x-cloak x-transition.opacity.duration.300ms>
                        <a href="{{ route('login') }}" class="py-3 font-semibold">Masuk ke sistem</a>
                        <a href="{{ route('aplikasi.unduh') }}" class="py-3">Unduh untuk Android atau Windows</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>
    <span id="isi-siap" hidden></span>
    <button type="button" id="ke-atas" onclick="scrollTo({ top: 0, behavior: 'smooth' })" class="fixed bottom-5 right-5 z-40 grid place-items-center w-11 h-11 rounded-full border border-white/50 text-white" style="background: var(--biru)" aria-label="Kembali ke atas">
        <i data-lucide="arrow-up" class="w-5 h-5"></i>
    </button>

    {{-- KAKI --}}
    <footer style="background: var(--tinta); " class="relative text-white/75">
        <div class="wadah py-14 grid gap-10 md:grid-cols-12">
            <div class="md:col-span-5">
                <div class="flex items-center gap-3">
                    @if($logo)<img src="{{ $logo }}" alt="" class="h-12 w-12 rounded-full bg-white object-contain p-0.5">@endif
                    <p class="huruf-judul font-bold text-[26px] text-white">{{ $namaSitus }}</p>
                </div>
                <p class="mt-3 text-[15px] leading-relaxed max-w-sm">{{ $setting->footer_description ?? 'Persekutuan dan pelayanan Gereja Protestan Indonesia di Tanah Papua.' }}</p>
                <div class="mt-6 flex flex-wrap gap-x-6 gap-y-2">
                    @foreach(['social_facebook' => 'Facebook', 'social_instagram' => 'Instagram', 'social_youtube' => 'YouTube', 'social_twitter' => 'X'] as $kolom => $nama)
                        @if($setting->{$kolom} ?? null)
                            <a href="{{ $setting->{$kolom} }}" target="_blank" rel="noopener noreferrer" class="text-[15px] font-semibold text-white underline underline-offset-4 decoration-white/40 hover:decoration-white">{{ $nama }}</a>
                        @endif
                    @endforeach
                </div>
            </div>
            <div class="md:col-span-3">
                <p class="font-semibold text-white">Jelajahi</p>
                <ul class="mt-4 space-y-2.5 text-[15px]">
                    <li><a href="{{ $tautan('tentang') }}" class="hover:text-white">Tentang kami</a></li>
                    <li><a href="{{ $tautan('pelayanan') }}" class="hover:text-white">Pelayanan</a></li>
                    <li><a href="{{ $tautan('wilayah') }}" class="hover:text-white">Wilayah pelayanan</a></li>
                    <li><a href="{{ route('struktur.publik') }}" class="hover:text-white">Struktur organisasi</a></li>
                    <li><a href="{{ route('posts.public.index') }}" class="hover:text-white">Berita dan kegiatan</a></li>
                    <li><a href="{{ route('aplikasi.unduh') }}" class="hover:text-white">Unduh aplikasi SIM</a></li>
                </ul>
            </div>
            <div class="md:col-span-4">
                <p class="font-semibold text-white">Kantor sinode</p>
                <ul class="mt-4 space-y-2.5 text-[15px]">
                    <li class="whitespace-pre-line">{{ ($setting->contact_address ?? null) ?: \App\Support\Kop::ALAMAT_SINODE }}</li>
                    @if($setting->contact_phone ?? null)<li class="whitespace-nowrap">{{ $setting->contact_phone }}</li>@endif
                    @if($setting->contact_email ?? null)<li><a href="mailto:{{ $setting->contact_email }}" class="hover:text-white [overflow-wrap:anywhere]">{{ $setting->contact_email }}</a></li>@endif
                    @if($setting->work_hours ?? null)<li>{{ $setting->work_hours }}</li>@endif
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="wadah py-6 flex flex-col sm:flex-row justify-between gap-2 text-sm text-white/70">
                <p>&copy; {{ date('Y') }} {{ $namaSitus }}</p>
                <a href="{{ route('login') }}" class="hover:text-white">Sistem informasi manajemen</a>
            </div>
        </div>
    </footer>

    @include('layouts.partials.ikon')
    <script>
        {
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js'));
            }
            const penanda = document.getElementById('offline-indicator');
            const perbarui = () => { penanda.classList.toggle('hidden', navigator.onLine); penanda.classList.toggle('flex', !navigator.onLine); };
            window.addEventListener('online', perbarui);
            window.addEventListener('offline', perbarui);
            perbarui();
        }
    </script>
    @include('layouts.partials.gerak-publik', ['bagian' => 'skrip'])
    @include('layouts.partials.tema-musiman', ['tema' => $temaMusim, 'bagian' => 'efek'])
    <x-popup-slideshow :popups="\App\Support\Tema::popup('publik')" tempat="publik" />
    @stack('scripts')
</body>
</html>
