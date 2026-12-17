{{--
    Tema musiman situs publik (Panel Tampilan). $tema dari App\Support\Tema::aktif(); $bagian: gaya | pita | efek.
    Hanya warna aksen, pita ucapan, dan hiasan ringan yang berubah. Hiasan mati bila pengguna memilih "kurangi gerakan".
--}}
@if($tema)
    @if($bagian === 'gaya')
        <style>
            :root { --merah: {{ $tema['utama'] }}; --merah-tua: {{ $tema['tua'] }}; --pink: {{ $tema['lembut'] }}; }
            .pita-musim { background: linear-gradient(90deg, {{ $tema['pita'] }}, {{ $tema['utama'] }} 50%, {{ $tema['pita'] }}); color: #fff; }
            .pita-musim .kilau { background: linear-gradient(90deg, transparent, rgba(255,255,255,.35), transparent); animation: kilau-pita 6s linear infinite; }
            @keyframes kilau-pita { from { transform: translateX(-100%); } to { transform: translateX(100%); } }
            #efek-musim { position: fixed; inset: 0; pointer-events: none; z-index: 45; }
        </style>
    @elseif($bagian === 'pita' && $tema['tampil_pita'])
        {{-- Selama pita tampil, isi halaman turun setinggi pita agar tidak tertutup header. --}}
        <div x-data="{ buka: sessionStorage.getItem('pitaMusim') !== @js($tema['kunci'].$tema['ucapan']) }" x-show="buka" x-cloak
             x-effect="document.body.style.paddingTop = buka ? '36px' : ''"
             class="pita-musim relative overflow-hidden text-[13px] sm:text-sm font-semibold">
            <span class="kilau absolute inset-0" aria-hidden="true"></span>
            <div class="wadah relative flex items-center justify-center gap-2 h-9">
                <span aria-hidden="true">✦</span>
                <span class="truncate">{{ $tema['ucapan'] }}</span>
                <span aria-hidden="true">✦</span>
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
            const warna = { bintang: ['#e6b422', '#f5d76e', @js($tema['utama']), '#2f855a'], kelopak: ['#fbcfe8', '#fde68a', '#ffffff', '#f9a8d4'],
                api: ['#f97316', '#facc15', '#ef4444'], konfeti: [@js($tema['utama']), '#ffffff', @js($tema['pita']), '#facc15'], cahaya: ['#fde68a', '#bfdbfe', '#ffffff'] }[jenis] || ['#e6b422'];
            const kanvas = document.getElementById('efek-musim'), c = kanvas.getContext('2d');
            let L = 0, T = 0, partikel = [], jalan = true;
            const ukur = () => { const r = window.devicePixelRatio || 1; L = innerWidth; T = innerHeight; kanvas.width = L * r; kanvas.height = T * r; c.setTransform(r, 0, 0, r, 0, 0); };
            const acak = (a, b) => a + Math.random() * (b - a);
            const baru = (awal) => ({
                x: acak(0, L), y: jenis === 'api' ? (awal ? acak(0, T) : T + 10) : (awal ? acak(0, T) : -15),
                r: acak(3, jenis === 'kelopak' ? 8 : 5), v: acak(.35, 1.1), ayun: acak(0, 6.28), putar: acak(0, 6.28),
                w: warna[Math.floor(Math.random() * warna.length)], umur: 0, maks: acak(120, 260),
            });
            const bintang = (x, y, r) => { c.beginPath(); for (let i = 0; i < 10; i++) { const s = i % 2 ? r * .45 : r, a = i * Math.PI / 5 - Math.PI / 2; c.lineTo(x + Math.cos(a) * s, y + Math.sin(a) * s); } c.closePath(); c.fill(); };
            const gambar = () => {
                if (! jalan) return;
                c.clearRect(0, 0, L, T);
                partikel.forEach((p, i) => {
                    p.ayun += .02; p.putar += .03; p.umur++;
                    if (jenis === 'api') { p.y -= p.v * 1.3; p.x += Math.sin(p.ayun) * .5; }
                    else if (jenis === 'cahaya') { /* berkelip di tempat */ }
                    else { p.y += p.v; p.x += Math.sin(p.ayun) * .6; }
                    c.save(); c.fillStyle = p.w;
                    c.globalAlpha = jenis === 'cahaya' ? Math.sin(Math.PI * p.umur / p.maks) * .9 : jenis === 'api' ? Math.max(0, 1 - (T - p.y) / (T * .7)) : .85;
                    if (jenis === 'bintang' || jenis === 'cahaya') { c.shadowColor = p.w; c.shadowBlur = 8; bintang(p.x, p.y, p.r + 1); }
                    else if (jenis === 'kelopak') { c.translate(p.x, p.y); c.rotate(p.putar); c.beginPath(); c.ellipse(0, 0, p.r, p.r * .5, 0, 0, 6.28); c.fill(); }
                    else if (jenis === 'konfeti') { c.translate(p.x, p.y); c.rotate(p.putar); c.fillRect(-p.r, -p.r * .4, p.r * 2, p.r * .8); }
                    else { c.beginPath(); c.arc(p.x, p.y, p.r * .6, 0, 6.28); c.fill(); }
                    c.restore();
                    const habis = jenis === 'api' ? p.y < T * .3 : jenis === 'cahaya' ? p.umur > p.maks : p.y > T + 15;
                    if (habis) partikel[i] = baru(false);
                });
                requestAnimationFrame(gambar);
            };
            ukur(); addEventListener('resize', ukur);
            const jumlah = innerWidth < 640 ? 14 : 30;
            for (let i = 0; i < jumlah; i++) partikel.push(baru(true));
            document.addEventListener('visibilitychange', () => { jalan = ! document.hidden; if (jalan) requestAnimationFrame(gambar); });
            requestAnimationFrame(gambar);
        })();
        </script>
    @endif
@endif
