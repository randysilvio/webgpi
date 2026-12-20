<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $namaSitus = $setting->site_name ?? 'Sinode GPI Papua';
        $logo = ($setting->logo_path ?? null) && Storage::disk('public')->exists($setting->logo_path) ? Storage::url($setting->logo_path) : null;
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,500..900&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('layouts.partials.tema', ['tanpaHuruf' => true])
    <style>
        /*
           Situs publik: warna stola GPI Papua. Merah sebagai warna utama (tombol, tautan),
           biru tua untuk bidang besar, hitam untuk teks dan kaki halaman,
           merah muda sebagai aksen lembut, putih sebagai dasar.
           Huruf: Archivo (judul) + Instrument Sans (teks).
        */
        :root {
            --putih: #ffffff;
            --tinta: #141218;
            --abu: #5a5660;
            --garis: #ece6e9;
            --lembut: #fbf1f4;
            --merah: #c8102e;
            --merah-tua: #900c22;
            --biru: #14306e;
            --biru-muda: #23479a;
            --pink: #f6bfce;
        }
        body.publik { background: var(--putih); color: var(--tinta); font-family: 'Instrument Sans', system-ui, sans-serif; font-size: 16px; line-height: 1.6; overflow-x: clip; }
        .publik .huruf-judul { font-family: 'Archivo', 'Instrument Sans', sans-serif; font-stretch: 88%; letter-spacing: -0.02em; line-height: 1.05; }
        .publik .wadah { max-width: 1240px; margin-inline: auto; padding-inline: max(5vw, 16px); }
        .publik .judul-seksi { font-family: 'Archivo', sans-serif; font-stretch: 88%; font-weight: 800; letter-spacing: -0.02em; line-height: 1.05; font-size: clamp(30px, 4vw, 46px); }
        .publik .teks-lead { font-size: 17px; line-height: 1.65; color: var(--abu); max-width: 62ch; }
        .publik .tombol { display: inline-flex; align-items: center; gap: .5rem; height: 46px; padding-inline: 1.25rem; border-radius: 999px; font-weight: 600; font-size: 15px; transition: background-color .2s, color .2s, border-color .2s; white-space: nowrap; }
        .publik .tombol-isi { background: var(--merah); color: #fff; }
        .publik .tombol-isi:hover { background: var(--merah-tua); }
        .publik .tombol-terang { background: #fff; color: var(--tinta); }
        .publik .tombol-terang:hover { background: var(--pink); }
        .publik .tombol-garis { border: 1.5px solid rgba(255,255,255,.55); color: #fff; }
        .publik .tombol-garis:hover { border-color: #fff; background: rgba(255,255,255,.08); }
        .publik .tautan-nav { padding: .5rem .75rem; font-size: 15px; font-weight: 500; border-radius: 999px; transition: color .2s, background-color .2s; }
        .publik .input { border-radius: 10px; border-color: #ddd5da; font-size: 16px; }
        .publik .input:focus { border-color: var(--merah); --tw-ring-color: rgba(200, 16, 46, .15); }
        .publik .label { font-size: 14px; color: var(--tinta); }
        /* Label kecil di atas judul seksi: garis emas + huruf kapital berjarak. */
        .publik .alis { display: inline-flex; align-items: center; gap: .75rem; font-size: 13px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; color: var(--merah); }
        .publik .alis::before { content: ""; width: 28px; height: 2px; border-radius: 2px; background: #c9a24d; }
        .publik .alis-terang { color: var(--pink); }
        .publik .tautan-panah { display: inline-flex; align-items: center; gap: .4rem; font-weight: 600; color: var(--merah); }
        .publik .tautan-panah i, .publik .tautan-panah svg { transition: transform .25s; }
        .publik .tautan-panah:hover i, .publik .tautan-panah:hover svg { transform: translateX(3px); }
        /* Muncul halus saat digulir (hanya bila JS aktif). */
        .js-muncul .publik [data-muncul] { opacity: 0; transform: translateY(18px); transition: opacity .8s ease, transform .8s cubic-bezier(.2,.7,.2,1); }
        .js-muncul .publik [data-muncul].tampak { opacity: 1; transform: none; }
        @media (prefers-reduced-motion: reduce) { .publik * { transition: none !important; animation: none !important; } .js-muncul .publik [data-muncul] { opacity: 1; transform: none; } }
    </style>
    @include('layouts.partials.tema-musiman', ['tema' => $temaMusim, 'bagian' => 'gaya'])
    @stack('styles')
    <script>if ('IntersectionObserver' in window && ! matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('js-muncul');</script>
</head>
<body class="publik antialiased" x-data="{ menu: false, gulir: false, atas: false }" @scroll.window="gulir = window.scrollY > 40; atas = window.scrollY > 700">

    <div id="offline-indicator" class="hidden fixed bottom-5 left-1/2 -translate-x-1/2 z-[100] items-center gap-2 rounded-full px-5 py-2 text-sm text-white shadow-lg" style="background: var(--tinta)">
        <i data-lucide="wifi-off" class="w-4 h-4"></i> Anda sedang luring
    </div>

    {{-- NAVIGASI --}}
    <header class="fixed inset-x-0 top-0 z-50 transition-colors duration-300"
            :class="(gulir || menu || {{ $diBeranda ? 'false' : 'true' }}) ? 'bg-white text-[color:var(--tinta)] shadow-[0_1px_0_var(--garis)]' : 'bg-transparent text-white'">
        @include('layouts.partials.tema-musiman', ['tema' => $temaMusim, 'bagian' => 'pita'])
        <div class="wadah flex items-center justify-between h-[72px] gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0">
                @if($logo)
                    <img src="{{ $logo }}" alt="Logo {{ $namaSitus }}" class="h-10 w-10 shrink-0 object-contain rounded-full bg-white">
                @endif
                @if($temaMusim['logo'] ?? null)
                    {{-- Logo tematik (mis. logo HUT) dari Panel Tampilan, selama tema berlaku. --}}
                    <span class="h-8 w-px shrink-0 bg-current opacity-20" aria-hidden="true"></span>
                    <img src="{{ $temaMusim['logo'] }}" alt="Logo {{ $temaMusim['nama'] }}" class="logo-tematik h-10 w-auto max-w-[96px] sm:max-w-[120px] shrink-0 object-contain">
                @endif
                <span class="huruf-judul font-extrabold text-[19px] truncate">{{ $namaSitus }}</span>
            </a>

            <nav class="hidden lg:flex items-center gap-1">
                <a href="{{ $tautan('tentang') }}" class="tautan-nav hover:bg-black/5">Tentang</a>
                <a href="{{ $tautan('pelayanan') }}" class="tautan-nav hover:bg-black/5">Pelayanan</a>
                <a href="{{ $tautan('wilayah') }}" class="tautan-nav hover:bg-black/5">Wilayah</a>
                <a href="{{ route('struktur.publik') }}" class="tautan-nav hover:bg-black/5">Struktur</a>
                <a href="{{ route('posts.public.index') }}" class="tautan-nav hover:bg-black/5">Berita</a>
                <a href="{{ $tautan('kontak') }}" class="tautan-nav hover:bg-black/5">Kontak</a>
                <a href="{{ route('aplikasi.unduh') }}" class="tautan-nav hover:bg-black/5 inline-flex items-center gap-1.5"><i data-lucide="download" class="w-4 h-4"></i> Unduh Aplikasi</a>
                <a href="{{ route('login') }}" class="tombol ml-2 !h-10" :class="(gulir || {{ $diBeranda ? 'false' : 'true' }}) ? 'tombol-isi' : 'tombol-terang'">Masuk</a>
            </nav>

            <button type="button" class="lg:hidden grid place-items-center w-11 h-11 rounded-full hover:bg-black/5" @click="menu = !menu" aria-label="Menu">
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
                <a href="{{ route('aplikasi.unduh') }}" class="py-3 inline-flex items-center gap-2"><i data-lucide="download" class="w-5 h-5"></i> Unduh Aplikasi (Android / Windows)</a>
                <a href="{{ route('login') }}" class="tombol tombol-isi justify-center mt-3">Masuk ke sistem</a>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    {{-- KAKI --}}
    <footer style="background: var(--tinta); border-top: 4px solid var(--merah)" class="text-[#c4bfc7]">
        <div class="wadah py-16 grid gap-10 md:grid-cols-12">
            <div class="md:col-span-5">
                <div class="flex items-center gap-3">
                    @if($logo)<img src="{{ $logo }}" alt="" class="h-12 w-12 rounded-full bg-white object-contain p-0.5">@endif
                    <p class="huruf-judul font-extrabold text-[28px] text-white">{{ $namaSitus }}</p>
                </div>
                <p class="mt-3 text-[15px] leading-relaxed max-w-sm">{{ $setting->footer_description ?? 'Persekutuan dan pelayanan Gereja Protestan Indonesia di Tanah Papua.' }}</p>
                <div class="mt-6 flex flex-wrap gap-2">
                    @foreach(['social_facebook' => 'Facebook', 'social_instagram' => 'Instagram', 'social_youtube' => 'YouTube', 'social_twitter' => 'X'] as $kolom => $nama)
                        @if($setting->{$kolom} ?? null)
                            <a href="{{ $setting->{$kolom} }}" target="_blank" rel="noopener noreferrer" class="rounded-full border border-white/20 px-4 py-1.5 text-sm text-white/80 hover:border-[color:var(--pink)] hover:text-white">{{ $nama }}</a>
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
            <div class="wadah py-6 flex flex-col sm:flex-row justify-between gap-2 text-sm text-white/50">
                <p>&copy; {{ date('Y') }} {{ $namaSitus }}</p>
                <a href="{{ route('login') }}" class="hover:text-white">Sistem informasi manajemen</a>
            </div>
        </div>
    </footer>

    {{-- Kembali ke atas --}}
    <button type="button" x-show="atas" x-cloak x-transition.opacity @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="fixed bottom-5 right-5 z-40 grid place-items-center w-11 h-11 rounded-full text-white shadow-lg hover:opacity-90" style="background: var(--merah)" aria-label="Kembali ke atas">
        <i data-lucide="arrow-up" class="w-5 h-5"></i>
    </button>

    @include('layouts.partials.ikon')
    <script>
        {
            // Seksi bertanda data-muncul tampil halus; angka data-hitung berhitung naik sekali saat terlihat.
            const formatAngka = new Intl.NumberFormat('id-ID');
            const hitung = (el) => {
                const target = parseInt(el.dataset.hitung, 10) || 0, mulai = performance.now(), lama = 1400;
                const langkah = (t) => { const p = Math.min(1, (t - mulai) / lama); el.textContent = formatAngka.format(Math.round(target * (1 - Math.pow(1 - p, 3)))); if (p < 1) requestAnimationFrame(langkah); };
                requestAnimationFrame(langkah);
            };
            if (document.documentElement.classList.contains('js-muncul')) {
                const amati = new IntersectionObserver((entri) => entri.forEach((e) => {
                    if (! e.isIntersecting) return;
                    e.target.classList.add('tampak');
                    e.target.querySelectorAll('[data-hitung]').forEach(hitung);
                    amati.unobserve(e.target);
                }), { rootMargin: '0px 0px -8% 0px' });
                document.querySelectorAll('[data-muncul]').forEach((el) => amati.observe(el));
            }
        }
    </script>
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
    @include('layouts.partials.tema-musiman', ['tema' => $temaMusim, 'bagian' => 'efek'])
    <x-popup-slideshow :popups="\App\Support\Tema::popup('publik')" tempat="publik" />
    @stack('scripts')
</body>
</html>
