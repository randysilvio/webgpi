{{--
    Gerak halaman publik dan halaman masuk.
    - Isi di bawah layar muncul pelan sambil naik sedikit saat digulir: [data-muncul].
      Geser dari samping, [data-muncul="kiri"] atau "kanan", hanya untuk satu dua bagian saja agar tidak berlebihan.
    - Pindah halaman bergeser halus tanpa layar kosong (tombol Kembali bergeser sebaliknya); foto berita yang dibuka meluncur ke tempatnya.
    - Halaman tujuan disiapkan sejak tautannya disentuh (dilayani sw.js), jadi tidak terasa memuat.
    Tanpa JavaScript atau bila pengguna memilih "kurangi gerakan", semua isi langsung tampil.
    bagian: 'gaya' (di head) atau 'skrip' (akhir body).
--}}
@if($bagian === 'gaya')
<link rel="expect" href="#isi-siap" blocking="render">
<script>
    if ('IntersectionObserver' in window && ! matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.documentElement.classList.add('gerak');
        // Pembuka hanya beranimasi pada halaman pertama yang dibuka, supaya pindah halaman tidak terasa memuat ulang.
        let pernah = null; try { pernah = sessionStorage.getItem('kain-stola'); } catch {}
        if (! pernah) document.documentElement.classList.add('pertama');
    }

    // Hanya foto berita yang dibuka (atau ditutup) yang berpindah tempat; foto lain ikut melebur bersama halaman.
    const tandaiFoto = (alamat) => {
        const jalur = alamat && new URL(alamat, location.href).pathname, el = jalur && [...document.querySelectorAll('[data-foto]')].find((x) => x.dataset.foto === jalur);
        if (el) el.style.viewTransitionName = 'foto-berita';
        return el;
    };
    addEventListener('pageswap', (e) => { if (e.viewTransition) tandaiFoto(e.activation?.entry?.url); });
    addEventListener('pagereveal', (e) => {
        const a = window.navigation?.activation;
        document.documentElement.classList.toggle('mundur', a?.navigationType === 'traverse' && a.from?.index > a.entry?.index);
        document.querySelectorAll('[data-foto]').forEach((x) => x.style.viewTransitionName = '');
        const el = e.viewTransition && tandaiFoto(window.navigation?.activation?.from?.url);
        if (el) e.viewTransition.finished.finally(() => el.style.viewTransitionName = '');
    });
</script>
<style>
    @keyframes pudar { from { opacity: 0; } to { opacity: 1; } }
    @keyframes masuk { from { opacity: 0; translate: var(--dari, 24px) 0; } to { opacity: 1; translate: 0 0; } }
    @keyframes keluar { from { opacity: 1; translate: 0 0; } to { opacity: 0; translate: var(--ke, -16px) 0; } }
    .pertama .buka { --dari: -24px; animation: masuk 1s cubic-bezier(.2, .7, .2, 1) var(--d, .15s) both; }

    .g-geser { opacity: 0; translate: 0 18px; }
    .g-geser[data-muncul="kiri"] { translate: -28px 0; }
    .g-geser[data-muncul="kanan"] { translate: 28px 0; }
    .g-geser.g-geser.tampil { opacity: 1; translate: 0 0; transition: opacity .8s ease, translate .8s cubic-bezier(.2, .7, .2, 1); }
    .g-foto { opacity: 0; }
    .g-foto.tampil { opacity: 1; transition: opacity .9s ease; }

    @media (prefers-reduced-motion: no-preference) {
        @view-transition { navigation: auto; }
        /* Halaman baru bergeser masuk sebelum halaman lama hilang: tanpa layar kosong, dan tulisan tidak lama bertumpuk. */
        ::view-transition-old(root) { --ke: -16px; animation: keluar .26s cubic-bezier(.4, 0, .8, .6) both; }
        ::view-transition-new(root) { --dari: 24px; animation: masuk .55s cubic-bezier(.16, 1, .3, 1) .08s both; }
        .mundur::view-transition-old(root) { --ke: 16px; }
        .mundur::view-transition-new(root) { --dari: -24px; }
        body > header { view-transition-name: kepala; }
        ::view-transition-group(*) { animation-duration: .7s; animation-timing-function: cubic-bezier(.3, 0, .1, 1); }
        ::view-transition-group(kepala) { animation-duration: .4s; }
        ::view-transition-group(kepala) { z-index: 10; }
        /* Kain tidak ikut melebur: kain di halaman baru langsung meneruskan gerak kain sebelumnya. */
        [data-kain] { view-transition-name: kain-stola; }
        ::view-transition-group(kain-stola) { animation: none; }
        ::view-transition-old(kain-stola) { animation: none; opacity: 0; }
        ::view-transition-new(kain-stola) { animation: none; mix-blend-mode: normal; }
        ::view-transition-old(kain-stola):only-child { opacity: 1; animation: pudar .3s ease reverse both; }
        ::view-transition-new(kain-stola):only-child { animation: pudar .5s ease both; }
    }
</style>
@else
<script>
{
    // Halaman tanpa kain: lupakan letak kain terakhir, tetapi jamnya tetap berjalan. Sekaligus menandai kunjungan.
    if (! document.querySelector('[data-kain]')) try { const k = JSON.parse(sessionStorage.getItem('kain-stola')); sessionStorage.setItem('kain-stola', JSON.stringify({ lahir: k?.lahir })); } catch {}

    const kepala = document.querySelector('body > header'), keAtas = document.getElementById('ke-atas');
    const gulung = () => { kepala.classList.toggle('tergulir', scrollY > 40); keAtas?.classList.toggle('tampak', scrollY > 900); };
    addEventListener('scroll', gulung, { passive: true }); gulung();

    const disiapkan = new Map();
    const siapkan = (e) => {
        const a = e.target.closest?.('a[href]'), sw = navigator.serviceWorker?.controller;
        if (! a || ! sw || a.target || a.hasAttribute('download') || a.origin !== location.origin || navigator.connection?.saveData) return;
        const u = a.origin + a.pathname + a.search;
        if (! /^\/($|berita|struktur-organisasi$)/.test(a.pathname) || a.pathname + a.search === location.pathname + location.search || Date.now() - (disiapkan.get(u) || 0) < 25000) return;
        disiapkan.set(u, Date.now()); sw.postMessage({ siapkan: u });
    };
    ['pointerover', 'touchstart', 'focusin'].forEach((j) => document.addEventListener(j, siapkan, { passive: true }));

    if (document.documentElement.classList.contains('gerak')) {
        // Angka berhitung naik sekali saat terlihat.
        const angka = new Intl.NumberFormat('id-ID');
        const hitung = (el) => {
            const tuju = parseInt(el.dataset.hitung, 10) || 0, mulai = performance.now();
            const langkah = (t) => { const p = Math.max(0, Math.min(1, (t - mulai) / 1800)); el.textContent = angka.format(Math.round(tuju * (1 - Math.pow(1 - p, 4)))); if (p < 1) requestAnimationFrame(langkah); };
            requestAnimationFrame(langkah);
        };
        const tampil = (el) => {
            pengamat.unobserve(el); el.classList.add('tampil');
            (el.matches('[data-hitung]') ? [el] : el.querySelectorAll('[data-hitung]')).forEach(hitung);
            setTimeout(() => el.classList.remove('g-geser', 'tampil'), 1200);
        };
        const pengamat = new IntersectionObserver((d) => d.forEach((x) => x.isIntersecting && tampil(x.target)), { rootMargin: '0px 0px -6% 0px' });
        document.querySelectorAll('[data-muncul]').forEach((el) => {
            // Yang sudah terlihat saat halaman dibuka dibiarkan, agar tidak berkedip.
            if (el.getBoundingClientRect().top < innerHeight) return;
            el.classList.add('g-geser'); pengamat.observe(el);
        });
        addEventListener('beforeprint', () => document.querySelectorAll('.g-geser').forEach((el) => el.classList.remove('g-geser')));

        // Pita tahun gerejawi beriak pelan selama terlihat.
        const pita = document.querySelector('[data-pita]');
        if (pita) {
            const lembar = [...pita.querySelectorAll('path')].map((el) => ({ el, t: el.getAttribute('d').slice(1, -1).split('L').map((p) => p.split(' ').map(Number)) }));
            let jalan = 0;
            const riak = (ms) => {
                const w = ms / 1000;
                for (const { el, t } of lembar) el.setAttribute('d', 'M' + t.map(([x, y]) => x + ' ' + (y + 4 * Math.sin(x * .0075 - w * .55) + 2 * Math.sin(x * .017 + w * .4)).toFixed(1)).join('L') + 'Z');
                jalan = requestAnimationFrame(riak);
            };
            new IntersectionObserver(([d]) => { cancelAnimationFrame(jalan); jalan = d.isIntersecting ? requestAnimationFrame(riak) : 0; }).observe(pita);
        }

        // Foto yang berkasnya belum tiba muncul perlahan, tidak tiba-tiba.
        document.querySelectorAll('main img').forEach((img) => {
            if (img.complete) return;
            const selesai = () => { img.classList.add('tampil'); setTimeout(() => img.classList.remove('g-foto', 'tampil'), 1000); };
            img.classList.add('g-foto'); img.addEventListener('load', selesai, { once: true }); img.addEventListener('error', selesai, { once: true });
        });
    }
}
</script>
@endif
