{{--
    Sidebar panel admin: panel terang membulat dengan logo di atas stola gantung warna liturgis (layouts.partials.kain-logo).
    Kelompok menu tertutup kecuali yang sedang dipakai; kelompok yang dibuka pengguna diingat di perangkat (menu-buka).
    Di layar lebar sidebar dapat diciutkan menjadi ikon kelompok (html[data-menu=ciut], diingat sebagai menu-ciut);
    daftar menunya lalu muncul di samping ikon. Di HP sidebar dibuka lewat tombol menu (menuTerbuka, Alpine).
    Ukuran memakai rem agar mengikuti pilihan ukuran tulisan pengguna.
--}}
<aside id="sidebar" :class="{ terbuka: menuTerbuka }">
    <div class="sb-kepala">
        @include('layouts.partials.kain-logo')
        <a href="{{ route($modeInti ? 'admin.aplikasi' : 'admin.dashboard') }}" class="sb-merek">
            <img src="{{ $logoUrl ?? asset('aplikasi/ikon-192.png') }}" alt="">
            <span>
                <strong>{{ $appSetting->site_name ?? 'SIM GPI Papua' }}</strong>
                <small>{{ $appSetting->site_tagline ?? 'Sinode GPI di Papua' }}</small>
            </span>
        </a>
        <button type="button" id="sb-ciut" class="sb-tombol" aria-label="Ciutkan menu" title="Ciutkan menu"><i data-lucide="panel-left"></i></button>
        <button type="button" class="sb-tombol sb-tutup" @click="menuTerbuka = false" aria-label="Tutup menu"><i data-lucide="x"></i></button>
    </div>

    <nav id="sidebar-nav" aria-label="Menu utama">
        @foreach($menu as $g => $grup)
            @php
                $item = collect($grup['item'])->map(fn ($i) => $i + [
                    'terpilih' => \App\Support\Menu::aktif($i['aktif']),
                    'jumlah' => \App\Support\Menu::jumlah($i),
                ]);
                $grupAktif = $item->contains('terpilih', true);
                $terbuka = $grupAktif || $modeInti;
                $jumlahGrup = $item->sum('jumlah');
            @endphp
            @if($grup['judul'])
                <button type="button" class="sb-menu sb-kelompok {{ $grupAktif ? 'sb-dipakai' : '' }}" data-kelompok="{{ $grup['judul'] }}"
                        @if($grup['judul'] === \App\Support\Menu::LIHAT) title="Data milik kantor atau bidang lain, hanya dibaca" @endif
                        aria-controls="sb-isi-{{ $g }}" aria-expanded="{{ $terbuka ? 'true' : 'false' }}">
                    <i data-lucide="{{ $grup['ikon'] ?? 'folder' }}"></i>
                    <span class="sb-nama">{{ $grup['judul'] }}</span>
                    @if($jumlahGrup > 0)<span class="sb-angka" title="Menunggu tindakan">{{ $jumlahGrup > 99 ? '99+' : $jumlahGrup }}</span>@endif
                    <i data-lucide="chevron-down" class="sb-panah"></i>
                </button>
            @endif
            <div @if($grup['judul']) id="sb-isi-{{ $g }}" class="sb-isi" @unless($terbuka) hidden @endunless @endif>
                @if($grup['judul'])<p class="sb-judul" aria-hidden="true">{{ $grup['judul'] }}</p>@endif
                @foreach($item as $i)
                    <a href="{{ route($i['route']) }}" class="sb-menu" @if($i['terpilih']) aria-current="page" @endif>
                        <i data-lucide="{{ $i['ikon'] }}"></i>
                        <span class="sb-nama">{{ $i['label'] }}</span>
                        @if($i['jumlah'] > 0)<span class="sb-angka" title="Menunggu tindakan">{{ $i['jumlah'] > 99 ? '99+' : $i['jumlah'] }}</span>@endif
                    </a>
                @endforeach
            </div>
            @if($loop->first && ! $grup['judul'])<hr>@endif
        @endforeach
        @if($modeInti)
            <div class="sb-catatan">
                Aplikasi ini hanya membawa fitur pendataan. Fitur lain ada di versi lengkap.
                <a href="{{ route('admin.aplikasi.mode', 'lengkap') }}">Buka versi lengkap</a>
            </div>
        @elseif(\App\Support\Aplikasi::dipakai() && (\App\Support\Aplikasi::dipakai()[0] ?? null) === 'android')
            <div class="sb-catatan"><a href="{{ route('admin.aplikasi.mode', 'inti') }}">Kembali ke mode pendataan</a></div>
        @endif
    </nav>
</aside>
<script>
(() => {
    const H = document.documentElement, nav = document.getElementById('sidebar-nav'), tombol = document.getElementById('sb-ciut');
    const lebar = matchMedia('(min-width: 1024px)'), ciut = () => lebar.matches && H.dataset.menu === 'ciut';
    const kelompok = [...nav.querySelectorAll('.sb-kelompok')], isi = (k) => document.getElementById(k.getAttribute('aria-controls'));
    const simpan = (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} }, baca = (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } };
    const buka = (k, ya) => { k.setAttribute('aria-expanded', ya); isi(k).hidden = ! ya; };
    let diingat = []; try { diingat = JSON.parse(baca('menu-buka')) || []; } catch (e) {}
    const bawaan = new Set(kelompok.filter((k) => k.getAttribute('aria-expanded') === 'true'));

    const atur = () => {
        const c = ciut(), teks = c ? 'Lebarkan menu' : 'Ciutkan menu';
        kelompok.forEach((k) => buka(k, ! c && (bawaan.has(k) || diingat.includes(k.dataset.kelompok))));
        nav.querySelectorAll('.sb-kelompok, :scope > div:not(.sb-isi) > .sb-menu').forEach((m) => c ? m.title = m.querySelector('.sb-nama').textContent : m.removeAttribute('title'));
        tombol.title = teks; tombol.setAttribute('aria-label', teks);
    };
    const tutupDaftar = () => { const k = ciut() && kelompok.find((x) => x.getAttribute('aria-expanded') === 'true'); if (k) buka(k, false); return k || null; };

    nav.addEventListener('click', (e) => {
        const k = e.target.closest('.sb-kelompok'); if (! k) return;
        const ya = k.getAttribute('aria-expanded') !== 'true';
        if (! ciut()) {
            buka(k, ya); bawaan.delete(k);
            diingat = diingat.filter((n) => n !== k.dataset.kelompok); if (ya) diingat.push(k.dataset.kelompok);
            return simpan('menu-buka', JSON.stringify(diingat));
        }
        tutupDaftar(); buka(k, ya);
        if (ya) { const d = isi(k); d.style.top = Math.max(12, Math.min(k.getBoundingClientRect().top - 8, innerHeight - d.offsetHeight - 12)) + 'px'; }
    });
    document.addEventListener('click', (e) => { if (! e.target.closest('.sb-isi, .sb-kelompok')) tutupDaftar(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutupDaftar()?.focus(); });
    nav.addEventListener('scroll', () => tutupDaftar(), { passive: true });
    tombol.addEventListener('click', () => { const c = H.dataset.menu !== 'ciut'; c ? H.dataset.menu = 'ciut' : delete H.dataset.menu; simpan('menu-ciut', c ? '1' : ''); atur(); });
    lebar.addEventListener('change', atur);
    atur();

    // Posisi gulir diingat agar menu aktif tetap terlihat setelah pindah halaman.
    nav.scrollTop = parseInt(baca('sidebar-scroll-pos') || 0, 10);
    const kini = nav.querySelector('[aria-current]');
    if (kini && kini.offsetParent && ! ciut()) { const a = nav.getBoundingClientRect(), b = kini.getBoundingClientRect(); if (b.top < a.top || b.bottom > a.bottom) kini.scrollIntoView({ block: 'center' }); }
    addEventListener('beforeunload', () => simpan('sidebar-scroll-pos', nav.scrollTop));
})();
</script>
