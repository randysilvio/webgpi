{{--
    Tema musiman situs publik (Panel Tampilan). $tema dari App\Support\Tema::aktif(); $bagian: gaya | pita | efek.
    Hanya warna aksen, pita ucapan, logo tematik, dan hiasan halus yang berubah.
    Hiasan dibuat tenang (sedikit, pelan, transparan) dan mati bila pengguna memilih "kurangi gerakan".
--}}
@if($tema)
    @if($bagian === 'gaya')
        <style>
            :root { --merah: {{ $tema['utama'] }}; --merah-tua: {{ $tema['tua'] }}; --pink: {{ $tema['lembut'] }}; --aksen-musim: {{ $tema['aksen'] ?? '#d9b45a' }}; }
            .pita-musim { background: linear-gradient(90deg, {{ $tema['pita'] }}, {{ $tema['utama'] }} 50%, {{ $tema['pita'] }}); color: #fff; letter-spacing: .01em; }
            .pita-musim::after { content: ''; position: absolute; inset: auto 0 0 0; height: 1px; background: linear-gradient(90deg, transparent, var(--aksen-musim), transparent); opacity: .7; }
            .pita-musim .kilau { background: linear-gradient(100deg, transparent 30%, rgba(255,255,255,.22) 50%, transparent 70%); animation: kilau-pita 9s ease-in-out infinite; }
            .pita-musim .hias { color: var(--aksen-musim); opacity: .9; }
            @keyframes kilau-pita { 0% { transform: translateX(-100%); } 60%, 100% { transform: translateX(100%); } }
            .logo-tematik { filter: drop-shadow(0 1px 2px rgba(0,0,0,.18)); }
            #efek-musim { position: fixed; inset: 0; pointer-events: none; z-index: 45; opacity: 0; transition: opacity 1.6s ease; }
            #efek-musim.tampil { opacity: 1; }
        </style>
    @elseif($bagian === 'pita' && $tema['tampil_pita'])
        {{-- Selama pita tampil, isi halaman turun setinggi pita agar tidak tertutup header. --}}
        <div x-data="{ buka: sessionStorage.getItem('pitaMusim') !== @js($tema['kunci'].$tema['ucapan']) }" x-show="buka" x-cloak
             x-effect="document.body.style.paddingTop = buka ? '36px' : ''"
             class="pita-musim relative overflow-hidden text-[13px] sm:text-sm font-medium">
            <span class="kilau absolute inset-0" aria-hidden="true"></span>
            <div class="wadah relative flex items-center justify-center gap-3 h-9">
                <span class="hias text-[10px]" aria-hidden="true">◆</span>
                <span class="truncate">{{ $tema['ucapan'] }}</span>
                <span class="hias text-[10px]" aria-hidden="true">◆</span>
                <button type="button" class="absolute right-2 sm:right-4 grid place-items-center h-7 w-7 rounded-full hover:bg-white/15" aria-label="Tutup ucapan"
                        @click="buka = false; sessionStorage.setItem('pitaMusim', @js($tema['kunci'].$tema['ucapan']))">&times;</button>
            </div>
        </div>
    @elseif($bagian === 'efek' && $tema['tampil_efek'])
        <canvas id="efek-musim" aria-hidden="true"></canvas>
        <script>
        (function () {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const jenis = @js($tema['efek']);
            const utama = @js($tema['utama']), aksen = @js($tema['aksen'] ?? '#d9b45a');

            // Palet halus: emas, putih gading, dan warna tema; tanpa warna mencolok.
            const palet = {
                bintang: [aksen, '#fff6dc', '#ffffff'],
                cahaya: [aksen, '#ffffff', utama],
                kelopak: ['#f7dbe3', '#fbeedd', '#ffffff', aksen],
                api: ['#f6b562', '#f39b4f', aksen],
                konfeti: [aksen, '#f3dfa2', '#fff3cf'],
            }[jenis] || [aksen];

            // Jumlah sengaja sedikit agar tenang (ponsel | layar lebar).
            const atur = { bintang: [12, 26], cahaya: [9, 18], kelopak: [7, 14], api: [16, 32], konfeti: [28, 60] }[jenis] || [10, 20];

            const kanvas = document.getElementById('efek-musim'), c = kanvas.getContext('2d');
            let L = 0, T = 0, partikel = [], jalan = true, lalu = 0;
            const ukur = () => {
                const r = Math.min(window.devicePixelRatio || 1, 2);
                L = innerWidth; T = innerHeight;
                kanvas.width = L * r; kanvas.height = T * r; c.setTransform(r, 0, 0, r, 0, 0);
            };
            const acak = (a, b) => a + Math.random() * (b - a);
            const pilih = (d) => d[Math.floor(Math.random() * d.length)];

            const baru = (awal) => {
                const p = { x: acak(0, L), fase: acak(0, 6.283), w: pilih(palet), umur: 0, putar: acak(0, 6.283) };
                switch (jenis) {
                    case 'cahaya': // bokeh: lingkaran lembut besar, naik pelan
                        return Object.assign(p, { y: awal ? acak(0, T) : T + 40, r: acak(10, 34), vy: -acak(.08, .25), vx: acak(-.06, .06), maks: acak(900, 1600), a: acak(.06, .16) });
                    case 'api': // bara: titik hangat kecil, naik lalu memudar
                        return Object.assign(p, { y: awal ? acak(T * .4, T) : T + 6, r: acak(.8, 2), vy: -acak(.25, .6), vx: acak(-.1, .1), maks: acak(300, 600), a: acak(.45, .8) });
                    case 'kelopak': // kelopak: turun pelan dengan putaran
                        return Object.assign(p, { y: awal ? acak(-T * .2, T) : -20, r: acak(5, 9), vy: acak(.25, .5), vx: acak(-.15, .15), maks: 1e9, a: acak(.45, .7) });
                    case 'konfeti': // serbuk emas: butir halus melayang dan berkilau
                        return Object.assign(p, { y: acak(0, T), r: acak(.5, 1.5), vy: acak(-.05, .08), vx: acak(-.06, .06), maks: acak(600, 1400), a: acak(.35, .85) });
                    default: // bintang: kilau empat sudut, turun sangat pelan
                        return Object.assign(p, { y: awal ? acak(0, T) : -10, r: acak(2.5, 5.5), vy: acak(.1, .28), vx: acak(-.04, .04), maks: 1e9, a: acak(.4, .85) });
                }
            };

            // Pudar masuk-keluar menurut umur (0..1..0).
            const pudar = (p) => p.maks >= 1e9 ? 1 : Math.sin(Math.PI * Math.min(1, p.umur / p.maks));

            const kilau = (p, al) => {
                const r = p.r * (0.75 + 0.25 * Math.sin(p.fase * 2));
                c.globalAlpha = al * .35;
                const g = c.createRadialGradient(p.x, p.y, 0, p.x, p.y, r * 3);
                g.addColorStop(0, p.w); g.addColorStop(1, 'rgba(255,255,255,0)');
                c.fillStyle = g; c.beginPath(); c.arc(p.x, p.y, r * 3, 0, 6.283); c.fill();
                c.globalAlpha = al; c.fillStyle = p.w; c.beginPath();
                c.moveTo(p.x, p.y - r * 2); c.quadraticCurveTo(p.x, p.y, p.x + r * 2, p.y);
                c.quadraticCurveTo(p.x, p.y, p.x, p.y + r * 2); c.quadraticCurveTo(p.x, p.y, p.x - r * 2, p.y);
                c.quadraticCurveTo(p.x, p.y, p.x, p.y - r * 2); c.fill();
            };
            const bokeh = (p, al) => {
                c.globalAlpha = al;
                const g = c.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r);
                g.addColorStop(0, p.w); g.addColorStop(.6, p.w); g.addColorStop(1, 'rgba(255,255,255,0)');
                c.fillStyle = g; c.beginPath(); c.arc(p.x, p.y, p.r, 0, 6.283); c.fill();
            };
            const titik = (p, al, sinar) => {
                c.globalAlpha = Math.max(0, al); c.fillStyle = p.w;
                c.shadowColor = p.w; c.shadowBlur = sinar;
                c.beginPath(); c.arc(p.x, p.y, p.r, 0, 6.283); c.fill();
                c.shadowBlur = 0;
            };
            const kelopak = (p, al) => {
                c.save(); c.globalAlpha = al; c.translate(p.x, p.y); c.rotate(p.putar);
                c.scale(1, Math.max(.2, Math.abs(Math.cos(p.fase))));
                const g = c.createLinearGradient(-p.r, 0, p.r, 0);
                g.addColorStop(0, p.w); g.addColorStop(1, '#ffffff');
                c.fillStyle = g; c.beginPath();
                c.moveTo(0, -p.r); c.bezierCurveTo(p.r, -p.r * .6, p.r * .7, p.r * .8, 0, p.r);
                c.bezierCurveTo(-p.r * .7, p.r * .8, -p.r, -p.r * .6, 0, -p.r); c.fill();
                c.restore();
            };

            const gambar = (waktu) => {
                if (! jalan) return;
                const dt = lalu ? Math.min(3, (waktu - lalu) / 16.7) : 1; lalu = waktu;
                c.clearRect(0, 0, L, T);
                for (let i = 0; i < partikel.length; i++) {
                    const p = partikel[i];
                    p.umur += dt; p.fase += .012 * dt; p.putar += .004 * dt;
                    p.x += (p.vx + Math.sin(p.fase) * (jenis === 'kelopak' ? .35 : .12)) * dt;
                    p.y += p.vy * dt;
                    const f = pudar(p);
                    if (jenis === 'cahaya') bokeh(p, p.a * f);
                    else if (jenis === 'api') titik(p, p.a * f * (.7 + .3 * Math.sin(p.fase * 6)), 6);
                    else if (jenis === 'kelopak') kelopak(p, p.a);
                    else if (jenis === 'konfeti') titik(p, p.a * f * (.5 + .5 * Math.sin(p.fase * 4)), 3);
                    else kilau(p, p.a * (.55 + .45 * Math.sin(p.fase * 3)));

                    if (p.y > T + 40 || p.y < -50 || p.x < -50 || p.x > L + 50 || p.umur > p.maks) partikel[i] = baru(false);
                }
                c.globalAlpha = 1;
                requestAnimationFrame(gambar);
            };

            ukur(); addEventListener('resize', ukur);
            const jumlah = innerWidth < 640 ? atur[0] : atur[1];
            for (let i = 0; i < jumlah; i++) partikel.push(baru(true));
            document.addEventListener('visibilitychange', () => { jalan = ! document.hidden; lalu = 0; if (jalan) requestAnimationFrame(gambar); });
            requestAnimationFrame(gambar);
            requestAnimationFrame(() => kanvas.classList.add('tampil'));
        })();
        </script>
    @endif
@endif
