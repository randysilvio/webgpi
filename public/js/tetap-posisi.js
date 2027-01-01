/*
 * Setelah menyimpan, halaman kembali ke tempat yang sedang dikerjakan, bukan ke paling atas.
 * Berlaku untuk semua formulir POST di dalam <main> panel admin:
 *  - halaman yang sama dimuat ulang  → formulir/baris tadi berada di tempat yang sama di layar;
 *  - kembali ke daftar setelah mengubah → daftar dibuka pada posisi sebelum ditinggalkan.
 * Pesan berhasil/gagal dipindah ke bawah layar bila bagian atas halaman tidak terlihat.
 * Bila satu alamat dipakai beberapa formulir, tandai baris atau bagiannya dengan data-jangkar="nama-unik".
 */
(() => {
    const main = document.querySelector('main');
    if (!main) return;
    const KIRIMAN = 'posisi-kiriman', HALAMAN = 'posisi-halaman';
    const alamat = location.pathname + location.search;
    const baca = k => { try { return JSON.parse(sessionStorage.getItem(k)); } catch (e) { return null; } };
    const simpan = (k, v) => { try { v === null ? sessionStorage.removeItem(k) : sessionStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* penyimpanan ditutup: halaman ke atas seperti biasa */ } };
    const tanda = f => new URL(f.getAttribute('action') || '', location.href).href + '|' + (f.querySelector('input[name=_method]')?.value || '');
    const penggulir = () => [...main.querySelectorAll('.overflow-y-auto')];

    // Posisi tiap halaman di tab ini (20 terakhir), dan halaman asal sebelum halaman ini dibuka.
    const catatan = baca(HALAMAN) || { terakhir: null, isi: [] };
    const lama = catatan.isi.find(h => h.alamat === alamat);
    const asal = catatan.terakhir === alamat ? lama?.asal : catatan.terakhir;
    window.addEventListener('pagehide', () => {
        const c = baca(HALAMAN) || catatan;
        simpan(HALAMAN, { terakhir: alamat, isi: [{ alamat, asal, y: scrollY }, ...c.isi.filter(h => h.alamat !== alamat)].slice(0, 20) });
    });

    const ingatPosisi = f => {
        const j = f.closest('[data-jangkar]');
        simpan(KIRIMAN, {
            alamat, asal, y: scrollY, waktu: Date.now(),
            jangkar: j?.dataset.jangkar, form: tanda(f), atas: (j || f).getBoundingClientRect().top,
            dalam: penggulir().map(p => p.scrollTop),
        });
    };
    window.ingatPosisi = ingatPosisi; // untuk form.submit() lewat skrip, yang tidak memicu event submit
    // Di window supaya berjalan paling akhir: konfirmasi yang dibatalkan tidak dicatat. Formulir luring selalu dibatalkan lalu dikirim lewat fetch.
    window.addEventListener('submit', e => {
        const f = e.target;
        if (!main.contains(f) || (f.getAttribute('method') || '').toLowerCase() !== 'post' || f.target === '_blank') return;
        if (!e.defaultPrevented || f._mengirim) ingatPosisi(f);
    });
    window.addEventListener('luring-tersimpan', () => simpan(KIRIMAN, null));
    document.addEventListener('click', e => { if (e.target.closest('a[href]')) simpan(KIRIMAN, null); });

    const ingat = baca(KIRIMAN);
    simpan(KIRIMAN, null);
    if (!ingat || location.hash || Date.now() - ingat.waktu > 300000) return;
    const sama = ingat.alamat === alamat;
    if (!sama && (ingat.asal !== alamat || !lama)) return;

    let jangkar = null;
    if (sama) {
        if (ingat.jangkar) jangkar = main.querySelector('[data-jangkar="' + CSS.escape(ingat.jangkar) + '"]');
        else {
            const cocok = [...main.querySelectorAll('form')].filter(f => tanda(f) === ingat.form);
            if (cocok.length === 1) jangkar = cocok[0];
        }
    }

    let lepas = false;
    ['wheel', 'touchstart', 'keydown', 'mousedown'].forEach(n => window.addEventListener(n, () => { lepas = true; }, { once: true, passive: true }));
    const gulir = y => window.scrollTo({ top: y, behavior: 'instant' });
    const pulihkan = () => {
        if (lepas) return;
        if (!sama) return gulir(lama.y);
        penggulir().forEach((p, i) => { if (ingat.dalam?.[i]) p.scrollTop = ingat.dalam[i]; });
        // Formulir yang kini tertutup diwakili baris atau bagian terdekat yang terlihat.
        let el = jangkar;
        while (el && el !== main && !el.getClientRects().length) el = el.parentElement;
        const kotak = el && el !== main ? el.getBoundingClientRect() : null;
        if (!kotak || (el !== jangkar && kotak.height > innerHeight * 0.6)) return gulir(ingat.y);
        // Formulir yang tetap ada kembali persis; yang tadinya di luar layar dibawa ke dalam layar.
        const tetap = el === jangkar && !ingat.jangkar;
        gulir(scrollY + kotak.top - (tetap ? ingat.atas : Math.min(Math.max(ingat.atas, 120), innerHeight * 0.6)));
    };

    const pesan = [...main.querySelectorAll(':scope > .alert-success, :scope > .alert-danger, :scope > .alert-warning')];
    const gagal = pesan.some(p => p.classList.contains('alert-danger'));
    if (pesan.length && (sama ? ingat.y : lama.y) > 150) {
        const papan = document.createElement('div');
        papan.className = 'no-print fixed inset-x-4 bottom-20 z-30 max-h-[45vh] overflow-y-auto sm:left-auto sm:right-6 sm:w-full sm:max-w-md lg:bottom-6';
        papan.setAttribute('role', gagal ? 'alert' : 'status');
        pesan.forEach(p => papan.append(p));
        document.body.append(papan);
        // Peringatan dan galat tetap ada sampai ditutup.
        setTimeout(() => papan.querySelectorAll('.alert-success').forEach(p => p.remove()), 7000);
    }

    pulihkan();
    document.addEventListener('alpine:initialized', () => requestAnimationFrame(pulihkan));
    window.addEventListener('load', pulihkan);

    const baris = jangkar?.closest('tr, tbody');
    if (baris && !gagal && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        (baris.matches('tr') ? baris : baris.rows[0])?.querySelectorAll(':scope > td')
            .forEach(td => td.animate([{ backgroundColor: '#fdf0c4' }, { backgroundColor: 'transparent' }], { duration: 2500, easing: 'ease-in' }));
    }
})();
