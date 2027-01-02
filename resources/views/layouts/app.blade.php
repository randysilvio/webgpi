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
            ? [['judul' => 'Pendataan', 'ikon' => 'clipboard-list', 'item' => \App\Support\Aplikasi::menuInti()]]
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
    @include('layouts.partials.gaya-sidebar')
</head>
<body class="h-full antialiased text-slate-700 font-sans" x-data="{ menuTerbuka: false }">
    <div id="muat" aria-hidden="true"></div>

    {{-- Latar gelap saat menu dibuka di HP --}}
    <div x-show="menuTerbuka" x-cloak x-transition.opacity @click="menuTerbuka = false" class="fixed inset-0 bg-brand-950/60 z-40 lg:hidden"></div>

    @include('layouts.partials.sidebar')

    {{-- KONTEN --}}
    <div id="konten" class="min-h-full flex flex-col">
        <header id="kepala-halaman" class="h-16 flex items-center gap-3 px-4 sm:px-6 lg:px-8 sticky top-0 z-30">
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

                @if(session()->has('impersonate_by'))
                    {{-- Sedang menyamar: nama akun yang dipakai sudah tertulis di sebelah kanannya. --}}
                    <form method="POST" action="{{ route('admin.users.stop_impersonate') }}" class="shrink-0">
                        @csrf
                        <button type="submit" title="Anda sedang masuk sebagai {{ $user->name }}" class="flex items-center gap-2 h-9 px-3.5 rounded-full border border-amber-300 bg-amber-50 text-[13px] font-semibold text-amber-900 whitespace-nowrap hover:bg-amber-100">
                            <i data-lucide="arrow-left" class="w-4 h-4"></i>
                            <span class="sm:hidden">Kembali</span><span class="hidden sm:inline">Kembali ke akun saya</span>
                        </button>
                    </form>
                @endif

                <div class="relative" x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape.window="buka = false">
                    <button @click="buka = !buka" class="flex items-center gap-2.5 px-2 py-1 rounded-md hover:bg-slate-100" aria-label="Menu akun">
                        <span class="sm:hidden grid place-items-center w-9 h-9 rounded-md bg-brand-800 text-white text-xs font-semibold">{{ $inisial }}</span>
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

        <main class="flex-1 w-full max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-4 lg:pt-4 lg:pb-8">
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

            @if(! $modeInti && ($tabMenu = \App\Support\Menu::tab($menu)))
                <nav class="tab-menu no-print" aria-label="Halaman terkait">
                    @foreach($tabMenu as $t)
                        @php $angka = \App\Support\Menu::jumlah($t); @endphp
                        <a href="{{ route($t['route']) }}" @if(request()->routeIs($t['route'])) aria-current="page" @endif>{{ $t['label'] }}@if($angka)<span class="sb-angka" title="Menunggu tindakan">{{ $angka > 99 ? '99+' : $angka }}</span>@endif</a>
                    @endforeach
                </nav>
                {{-- Di HP tab yang dibuka digulir agar terlihat. --}}
                <script>{ const t = document.querySelector('.tab-menu'), a = t.querySelector('[aria-current]'); if (a) t.scrollLeft = a.offsetLeft - t.offsetLeft - 16; }</script>
            @endif

            @yield('content')
            @isset($slot)
                @isset($header)<div class="page-head"><div>{{ $header }}</div></div>@endisset
                {{ $slot }}
            @endisset
        </main>

        <footer class="px-4 sm:px-6 lg:px-8 py-4 text-xs text-slate-500 flex flex-col sm:flex-row justify-between gap-1 no-print">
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
                            <span class="w-11 h-8 mb-0.5 rounded-md bg-brand-800 text-white grid place-items-center"><i data-lucide="scan-line" class="w-5 h-5"></i></span>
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
    <script src="{{ asset('js/offlineManager.js') }}?v=3"></script>
    <script src="{{ asset('js/tetap-posisi.js') }}?v={{ filemtime(public_path('js/tetap-posisi.js')) }}"></script>
    @stack('scripts')
    <script>
        // Daftar pilihan yang bisa dicari (Select2): begitu dibuka, kursor langsung di kotak carinya.
        window.jQuery?.(document).on('select2:open', () => document.querySelector('.select2-container--open .select2-search__field')?.focus());
    </script>
    @include('layouts.partials.ikon')
</body>
</html>
