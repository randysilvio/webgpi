<!DOCTYPE html>
<html lang="id" class="h-full bg-white">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- PWA --}}
    <meta name="theme-color" content="#14306e">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('aplikasi/apple-touch-icon.png') }}">

    @php
        $appSetting = \App\Models\Setting::first();
        $logoUrl = ($appSetting && $appSetting->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($appSetting->logo_path))
            ? \Illuminate\Support\Facades\Storage::url($appSetting->logo_path) : null;
        $modeInti = \App\Support\Aplikasi::modeInti();
        $menu = $modeInti
            ? [['judul' => 'Pendataan', 'item' => \App\Support\Aplikasi::menuInti()]]
            : \App\Support\Menu::untukPengguna($appSetting);
        $user = Auth::user();
        $bolehCariAnggota = \App\Support\Akses::boleh('anggota');
        // yieldContent sudah meng-escape isi @section('…', '…'); dikembalikan dulu agar {{ }} tidak meng-escape dua kali ("&amp;amp;").
        $judulHalaman = html_entity_decode(trim($__env->yieldContent('header-title')) ?: trim($__env->yieldContent('title', 'Beranda')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $inisial = \Illuminate\Support\Str::of($user->name)->explode(' ')->filter()->take(2)->map(fn ($s) => mb_strtoupper(mb_substr($s, 0, 1)))->implode('');
    @endphp

    {{-- Ukuran tulisan pilihan pengguna di perangkat ini (halaman Akun dan Aplikasi). --}}
    <script>try { document.documentElement.dataset.tulisan = localStorage.getItem('ukuran-tulisan') || 'biasa'; } catch (e) {} window.CACHE_HALAMAN = 'simgpi-halaman-v5'; window.PENGGUNA = {{ (int) $user->id }};</script>
    <title>@yield('title', 'Beranda') · {{ $appSetting->site_name ?? 'SIM GPI Papua' }}</title>
    <link rel="icon" href="{{ $logoUrl ?? asset('aplikasi/ikon-192.png') }}" type="image/png">

    @include('layouts.partials.tema')
    @stack('styles')
    @if(isset($modeBaca) && ($modeBacaAwalan ?? null))
        <style>
            /* Mode baca: tombol tambah, ubah, hapus, dan impor milik modul ini disembunyikan (server tetap menolaknya). */
            main a[href^="{{ url($modeBacaAwalan) }}/create"], main a[href^="{{ url($modeBacaAwalan) }}"][href$="/edit"], main a[href^="{{ url($modeBacaAwalan) }}"][href*="import"],
            main form[method="POST"][action^="{{ url($modeBacaAwalan) }}"] { display: none !important; }
        </style>
    @endif
    <style>
        html[data-tulisan='besar'] { font-size: 112.5%; }
        html[data-tulisan='sangat-besar'] { font-size: 125%; }
        /* Garis tipis di atas selama halaman berikutnya diambil: penting saat sinyal lambat. */
        #muat { position: fixed; inset: 0 auto auto 0; z-index: 70; height: 3px; width: 0; background: #c8102e; opacity: 0; pointer-events: none; }
        #muat.jalan { opacity: 1; width: 88%; transition: width 9s cubic-bezier(.05, .7, .1, 1); }
        @media print { #muat { display: none; } }
        /* Perpindahan singkat, senada dengan halaman masuk. */
        @media (prefers-reduced-motion: no-preference) {
            @@view-transition { navigation: auto; }
            ::view-transition-group(*), ::view-transition-old(*), ::view-transition-new(*) { animation-duration: .24s; animation-timing-function: cubic-bezier(.4, 0, .2, 1); }
        }
    </style>
    @include('layouts.partials.gaya-utama')
</head>
<body class="h-full antialiased text-slate-700 font-sans" x-data="{ menuTerbuka: false }">
    <div id="muat" aria-hidden="true"></div>

    @if(session()->has('impersonate_by'))
        <div class="bg-amber-50 border-b border-amber-200 text-amber-900 px-4 py-2 text-center text-sm relative z-[60] flex flex-col sm:flex-row justify-center items-center gap-3">
            <span>Anda sedang masuk sebagai <b>{{ $user->name }}</b>.</span>
            <form method="POST" action="{{ route('admin.users.stop_impersonate') }}" class="inline">@csrf<button class="font-semibold underline underline-offset-2 hover:text-amber-700">Kembali ke akun saya</button></form>
        </div>
    @endif

    {{-- Latar gelap saat menu dibuka di HP --}}
    <div x-show="menuTerbuka" x-cloak x-transition.opacity @click="menuTerbuka = false" class="fixed inset-0 bg-brand-950/60 z-40 lg:hidden"></div>

    {{-- SIDEBAR --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 pl-3 bg-brand-800 text-white flex flex-col transition-transform duration-200 -translate-x-full lg:translate-x-0"
           :class="{ '-translate-x-full': !menuTerbuka }">
        <span class="stola absolute inset-y-0 left-0 w-3" aria-hidden="true"></span>
        <a href="{{ route($modeInti ? 'admin.aplikasi' : 'admin.dashboard') }}" class="flex items-center gap-3 px-5 py-4 shrink-0 border-b border-white/15">
            <img src="{{ $logoUrl ?? asset('aplikasi/ikon-192.png') }}" alt="" class="w-10 h-10 shrink-0 object-contain rounded-full bg-white">
            <span class="min-w-0 leading-tight">
                <span class="block text-[15px] font-bold truncate">{{ $appSetting->site_name ?? 'SIM GPI Papua' }}</span>
                <span class="block mt-0.5 text-xs text-white/75 truncate">{{ $appSetting->site_tagline ?? 'Sinode GPI di Papua' }}</span>
            </span>
        </a>

        {{-- Menu teks. Kelompok dapat dilipat; pilihan tersimpan di perangkat, kelompok halaman aktif selalu terbuka. --}}
        <nav id="sidebar-nav" class="flex-1 overflow-y-auto pb-8 text-sm" aria-label="Menu utama"
             x-data="{ lipat: JSON.parse(localStorage.getItem('menu-lipat') || '[]'),
                       ganti(g) { this.lipat = this.lipat.includes(g) ? this.lipat.filter(x => x !== g) : [...this.lipat, g]; localStorage.setItem('menu-lipat', JSON.stringify(this.lipat)); } }">
            @foreach($menu as $g => $grup)
                @php $grupAktif = collect($grup['item'])->contains(fn ($i) => \App\Support\Menu::aktif($i['aktif'])); @endphp
                <div class="{{ $g ? 'border-t border-white/15' : '' }} py-2">
                    @if($grup['judul'])
                        <button type="button" class="w-full flex items-center justify-between px-5 py-2 text-left font-bold" @click="ganti(@js($grup['judul']))"
                                :aria-expanded="{{ $grupAktif ? 'true' : "! lipat.includes('".e($grup['judul'])."')" }}">
                            {{ $grup['judul'] }}
                            @unless($grupAktif)<i data-lucide="chevron-down" class="w-4 h-4 text-white/60"></i>@endunless
                        </button>
                    @endif
                    <div @if($grup['judul'] && ! $grupAktif) x-show="! lipat.includes(@js($grup['judul']))" @endif>
                        @foreach($grup['item'] as $item)
                            @php
                                $aktif = \App\Support\Menu::aktif($item['aktif']);
                                $jumlah = isset($item['lencana']) ? \App\Support\Menu::lencana($item['lencana']) : 0;
                            @endphp
                            <a href="{{ route($item['route']) }}" @if($aktif) aria-current="page" @endif
                               class="flex items-center justify-between gap-3 px-5 py-[7px] {{ $aktif ? 'bg-white text-brand-800 font-semibold' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                                <span class="truncate">{{ $item['label'] }}</span>
                                @if($jumlah > 0)
                                    <span class="shrink-0 min-w-[1.4rem] h-5 px-1.5 grid place-items-center rounded-[3px] bg-rose-500 text-white text-[11px] font-semibold" title="Menunggu tindakan">{{ $jumlah > 99 ? '99+' : $jumlah }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
            @if($modeInti)
                <div class="mx-5 mt-4 pt-4 border-t border-white/15 text-xs leading-relaxed text-white/75">
                    Aplikasi ini hanya membawa fitur pendataan. Fitur lain ada di versi lengkap.
                    <a href="{{ route('admin.aplikasi.mode', 'lengkap') }}" class="mt-2 block font-semibold text-white underline underline-offset-4">Buka versi lengkap</a>
                </div>
            @elseif(\App\Support\Aplikasi::dipakai() && (\App\Support\Aplikasi::dipakai()[0] ?? null) === 'android')
                <a href="{{ route('admin.aplikasi.mode', 'inti') }}" class="mx-5 mt-4 block text-sm font-semibold underline underline-offset-4">Kembali ke mode pendataan</a>
            @endif
        </nav>
    </aside>

    {{-- KONTEN --}}
    <div class="lg:pl-64 min-h-full flex flex-col">
        <header class="h-16 flex items-center gap-3 px-4 sm:px-6 lg:px-8 bg-white border-b border-slate-200 sticky top-0 z-30">
            <button class="lg:hidden -ml-1 p-2 rounded-lg text-slate-500 hover:bg-white" @click="menuTerbuka = true" aria-label="Buka menu">
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>
            <h1 class="text-[15px] font-semibold text-slate-900 truncate">{{ $judulHalaman }}</h1>

            <div class="ml-auto flex items-center gap-2">
                @if($bolehCariAnggota)
                    <form action="{{ route('admin.anggota-jemaat.index') }}" method="GET" class="hidden md:block w-72">
                        <label class="relative block">
                            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="search" name="search" value="{{ request()->routeIs('admin.anggota-jemaat.index') ? request('search') : '' }}"
                                   placeholder="Cari anggota, NIK, atau No. KK"
                                   class="w-full h-9 pl-9 pr-3 rounded-lg border-slate-200 bg-white text-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500/20 focus:ring-4">
                        </label>
                    </form>
                @endif

                <div class="relative" x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape.window="buka = false">
                    <button @click="buka = !buka" class="flex items-center gap-2.5 px-2 py-1 rounded-[3px] hover:bg-slate-100" aria-label="Menu akun">
                        <span class="sm:hidden grid place-items-center w-9 h-9 rounded-[3px] bg-brand-800 text-white text-xs font-semibold">{{ $inisial }}</span>
                        <span class="hidden sm:block text-left leading-tight max-w-[10rem]">
                            <span class="block text-[13px] font-semibold text-slate-800 truncate">{{ $user->name }}</span>
                            <span class="block text-[11px] text-slate-400 truncate">{{ $user->roles->pluck('name')->first() ?? 'Pengguna' }}</span>
                        </span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 hidden sm:block"></i>
                    </button>
                    <div x-show="buka" x-cloak x-transition.origin.top.right
                         class="absolute right-0 mt-2 w-60 rounded-xl bg-white border border-slate-200 shadow-lg shadow-slate-900/5 p-1.5 z-50">
                        <div class="px-3 py-2 border-b border-slate-100 mb-1">
                            <p class="text-sm font-semibold text-slate-800 truncate">{{ $user->name }}</p>
                            <p class="text-xs text-slate-400 truncate">{{ $user->email }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-600 hover:bg-slate-50">
                            Profil & kata sandi
                        </a>
                        <a href="{{ route('admin.aplikasi.setelan') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-600 hover:bg-slate-50">
                            Akun dan aplikasi
                        </a>
                        <a href="{{ url('/') }}" target="_blank" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-600 hover:bg-slate-50">
                            Lihat situs publik
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-rose-600 hover:bg-rose-50">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 w-full max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
            <div id="offline-indicator" class="hidden mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                Koneksi internet terputus. Data yang disimpan akan dikirim saat sinyal kembali.
            </div>

            <div id="universal-offline-badge" class="hidden mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 items-center justify-between gap-3">
                <div>
                    <div class="font-semibold text-amber-900 text-sm" id="universal-offline-text">Menunggu sinyal</div>
                    <p class="text-xs text-amber-800">Ada <b id="universal-offline-count">0</b> data tersimpan di perangkat ini dan akan diunggah otomatis.</p>
                </div>
                <button onclick="syncAllOfflineData()" class="btn-primary btn-sm">Kirim sekarang</button>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger" x-data="{ tampil: true }" x-show="tampil">
                    <div class="flex-1">
                        <p class="font-semibold">Periksa kembali isian berikut</p>
                        <ul class="mt-1 list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                    <button @click="tampil = false" class="opacity-50 hover:opacity-100" aria-label="Tutup"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
            @endif

            @if ($baru = \App\Support\Aplikasi::perluPembaruan())
                <div class="alert alert-info" x-data="{ tampil: true }" x-show="tampil">
                    <div class="flex-1">Versi baru aplikasi SIM GPI Papua <b>v{{ \App\Support\Aplikasi::versi() }}</b> sudah tersedia (Anda memakai v{{ $baru[1] }}).
                        <a href="{{ \App\Support\Aplikasi::url($baru[0]) }}" class="font-semibold underline">Unduh sekarang</a></div>
                    <button @click="tampil = false" class="opacity-50 hover:opacity-100" aria-label="Tutup"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
            @endif

            @isset($modeBaca)
                <div class="alert alert-info">
                    <span>Mode baca. Anda dapat melihat data modul ini untuk pengawasan; perubahan dilakukan oleh {{ $modeBaca }}.</span>
                </div>
            @endisset
            @foreach (['success' => ['alert-success', 'circle-check'], 'error' => ['alert-danger', 'circle-alert'], 'warning' => ['alert-warning', 'info']] as $kunci => [$kelas, $ikon])
                @if (session($kunci))
                    <div class="alert {{ $kelas }}" x-data="{ tampil: true }" x-show="tampil">
                        <div class="flex-1">{!! nl2br(e(session($kunci))) !!}</div>
                        <button @click="tampil = false" class="opacity-50 hover:opacity-100" aria-label="Tutup"><i data-lucide="x" class="w-4 h-4"></i></button>
                    </div>
                @endif
            @endforeach

            @yield('content')
            @isset($slot)
                @isset($header)<div class="page-head"><div>{{ $header }}</div></div>@endisset
                {{ $slot }}
            @endisset
        </main>

        <footer class="px-4 sm:px-6 lg:px-8 py-4 text-xs text-slate-400 flex flex-col sm:flex-row justify-between gap-1 no-print">
            <span>&copy; {{ date('Y') }} Sinode Gereja Protestan Indonesia di Papua</span>
            <span>Sistem Informasi Manajemen</span>
        </footer>
        @if($modeInti)<div class="h-16 lg:hidden"></div>@endif
    </div>

    @if($modeInti)
        {{-- Navigasi bawah aplikasi Android: pekerjaan pendataan selalu satu ketukan. --}}
        @php
            // Beranda · Sensus · [Pindai] · Anggota · Berita. Pindai KK/KTP digabung di tombol tengah (lembar pilihan).
            $intiBoleh = collect(\App\Support\Aplikasi::menuInti())->keyBy('route');
            $pindai = $intiBoleh->only(['admin.sensus.pindai', 'admin.sensus.ktp'])->values();
            $navBawah = collect([
                ['route' => 'admin.aplikasi', 'label' => 'Beranda'],
                ['route' => 'admin.sensus.index', 'label' => 'Sensus'],
                ['route' => '_pindai', 'label' => 'Pindai'],
                ['route' => 'admin.anggota-jemaat.index', 'label' => 'Anggota'],
                ['route' => 'admin.posts.index', 'label' => 'Berita'],
            ])->filter(fn ($n) => $n['route'] === '_pindai' ? $pindai->isNotEmpty() : $intiBoleh->has($n['route']))
              ->map(fn ($n) => $n['route'] === '_pindai' ? $n : $n + $intiBoleh[$n['route']])->values();
        @endphp
        <div x-data="{ lembar: false }" class="lg:hidden no-print">
            <div x-show="lembar" x-cloak x-transition.opacity @click="lembar = false" class="fixed inset-0 z-40 bg-slate-900/40"></div>
            <div x-show="lembar" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
                 class="fixed inset-x-0 bottom-0 z-50 bg-white rounded-t p-5 space-y-2" style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom))">
                <p class="mb-3 font-semibold text-slate-900">Pindai dokumen</p>
                @foreach($pindai as $item)
                    <a href="{{ route($item['route']) }}" class="flex items-center gap-4 rounded-2xl border border-slate-200 p-4 active:bg-slate-50">
                        <span><span class="block font-semibold text-slate-900">{{ $item['label'] }}</span>
                        <span class="block text-xs text-slate-500">{{ $item['route'] === 'admin.sensus.pindai' ? 'Foto Kartu Keluarga untuk mengisi data seisi rumah' : 'Foto KTP untuk memperbarui atau menambah anggota' }}</span></span>
                    </a>
                @endforeach
            </div>
            <nav class="fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-300 grid" style="grid-template-columns: repeat({{ max(1, $navBawah->count()) }}, minmax(0, 1fr)); padding-bottom: env(safe-area-inset-bottom)">
                @foreach($navBawah as $item)
                    @if($item['route'] === '_pindai')
                        @php $aktif = request()->routeIs('admin.sensus.pindai*', 'admin.sensus.ktp*'); @endphp
                        <button type="button" @click="{{ $pindai->count() === 1 ? "window.location='".route($pindai[0]['route'])."'" : 'lembar = true' }}" class="flex flex-col items-center justify-center h-16 text-[11px] {{ $aktif ? 'text-brand-800 font-semibold' : 'text-slate-500' }}">
                            <span class="w-11 h-8 mb-0.5 rounded-[3px] bg-brand-800 text-white grid place-items-center"><i data-lucide="scan-line" class="w-5 h-5"></i></span>
                            Pindai
                        </button>
                    @else
                        @php $aktif = \App\Support\Menu::aktif($item['aktif']); $angka = isset($item['lencana']) ? \App\Support\Menu::lencana($item['lencana']) : 0; @endphp
                        <a href="{{ route($item['route']) }}" class="relative flex flex-col items-center justify-center gap-0.5 h-16 text-[11px] {{ $aktif ? 'text-brand-800 font-semibold' : 'text-slate-500' }}">
                            <i data-lucide="{{ $item['ikon'] }}" class="w-5 h-5 {{ $aktif ? 'text-brand-700' : 'text-slate-400' }}"></i>
                            {{ $item['label'] }}
                            @if($angka)<span class="absolute top-2 left-1/2 ml-2 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-rose-600 text-white text-[10px] font-semibold grid place-items-center">{{ $angka > 99 ? '99+' : $angka }}</span>@endif
                        </a>
                    @endif
                @endforeach
            </nav>
        </div>
    @endif

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
        }
        function updateOnlineStatus() {
            document.getElementById('offline-indicator').classList.toggle('hidden', navigator.onLine);
        }
        window.addEventListener('online', updateOnlineStatus);
        window.addEventListener('offline', updateOnlineStatus);
        updateOnlineStatus();

        // Simpan posisi gulir sidebar agar menu aktif tetap terlihat setelah pindah halaman.
        (function () {
            const nav = document.getElementById('sidebar-nav');
            const pos = localStorage.getItem('sidebar-scroll-pos');
            if (nav && pos) nav.scrollTop = parseInt(pos, 10);
            window.addEventListener('beforeunload', () => nav && localStorage.setItem('sidebar-scroll-pos', nav.scrollTop));
        })();

        // Tombol yang terkunci dibuka lagi bila halaman dikembalikan dari cache (tombol Back).
        window.addEventListener('pageshow', () => { const g = document.getElementById('muat'); clearTimeout(g._t); g.classList.remove('jalan'); });
        document.addEventListener('click', e => {
            const a = e.target.closest('a[href]');
            if (! a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || a.target || a.hasAttribute('download')) return;
            if (a.origin !== location.origin || (a.pathname === location.pathname && a.hash)) return;
            const g = document.getElementById('muat');
            // Garis muat hanya muncul bila halaman tujuan memang lama.
            clearTimeout(g._t);
            g._t = setTimeout(() => { g.classList.add('jalan'); g._t = setTimeout(() => g.classList.remove('jalan'), 12000); }, 600); // unduhan tidak memindahkan halaman
        });
        window.addEventListener('pageshow', () => document.querySelectorAll('button[type=submit][disabled]').forEach(b => { b.disabled = false; b.classList.remove('opacity-60'); }));

        // Cegah klik ganda pada tombol simpan (data dobel saat sinyal lambat).
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (form.dataset.noLock !== undefined || e.defaultPrevented) return;
            setTimeout(() => {
                if (e.defaultPrevented) return;
                form.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = true; b.classList.add('opacity-60'); });
            }, 0);
        });
    </script>
    <script src="{{ asset('js/offlineManager.js') }}"></script>
    @stack('scripts')
    @include('layouts.partials.ikon')
</body>
</html>
