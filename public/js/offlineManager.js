/*
 * Antrean luring SIM GPI Papua.
 * Formulir ber-class "offline-ready" dikirim lewat fetch:
 *  - berhasil  → pindah ke halaman tujuan seperti biasa (pesan sukses tetap muncul);
 *  - tanpa sinyal / sinyal terlalu lemah → data disimpan di perangkat (IndexedDB) dan dikirim otomatis
 *    saat sinyal kembali, memakai token baru (token lama di formulir bisa sudah kedaluwarsa).
 * Semua isian disimpan apa adanya (termasuk kolom[] ganda dan berkas), jadi tidak ada isian yang hilang.
 * Server menjawab kiriman antrean dengan JSON (middleware CatatAplikasi), sehingga penolakan
 * (mis. NIK ganda) tampil jelas di daftar antrean dan tidak dianggap terkirim.
 * Setiap pengisian membawa nomor unik (X-Kiriman), sehingga kiriman ulang tidak diproses dua kali.
 */
(function () {
    const DB_NAME = 'SIMGPI_OfflineDB';
    const STORE = 'form_queue';
    const BATAS_KIRIM_MS = 30000;
    let dbJanji = null;
    let sedangKirim = false;

    function db() {
        if (!dbJanji) {
            dbJanji = new Promise((ok, gagal) => {
                const r = indexedDB.open(DB_NAME, 1);
                r.onupgradeneeded = e => {
                    const d = e.target.result;
                    if (!d.objectStoreNames.contains(STORE)) d.createObjectStore(STORE, { keyPath: 'id', autoIncrement: true });
                };
                r.onsuccess = e => ok(e.target.result);
                r.onerror = () => gagal(r.error);
            });
        }
        return dbJanji;
    }

    async function toko(mode, kerja) {
        const d = await db();
        return new Promise((ok, gagal) => {
            const tx = d.transaction([STORE], mode);
            const hasil = kerja(tx.objectStore(STORE));
            tx.oncomplete = () => ok(hasil && 'result' in hasil ? hasil.result : undefined);
            tx.onerror = () => gagal(tx.error);
        });
    }

    const daftar = () => toko('readonly', s => s.getAll()).then(x => x || []);
    const simpan = item => toko('readwrite', s => s.put(item));
    const hapus = id => toko('readwrite', s => s.delete(id)).then(berubah);

    function berubah() {
        perbaruiLencana();
        document.dispatchEvent(new CustomEvent('antrean-berubah'));
    }

    async function perbaruiLencana() {
        let isi = [];
        try { isi = await daftar(); } catch (e) { return; }
        const badge = document.getElementById('universal-offline-badge');
        const angka = document.getElementById('universal-offline-count');
        const teks = document.getElementById('universal-offline-text');
        if (!badge || !angka) return;
        angka.innerText = isi.length;
        badge.classList.toggle('hidden', isi.length === 0);
        badge.classList.toggle('flex', isi.length > 0);
        if (teks && !sedangKirim) {
            const ditolak = isi.filter(i => i.status === 'gagal').length;
            teks.innerText = ditolak ? ditolak + ' data ditolak server, periksa di Beranda aplikasi' : 'Menunggu sinyal';
        }
    }

    function kabar(pesan, jenis) {
        let el = document.getElementById('kabar-luring');
        if (!el) {
            el = document.createElement('div');
            el.id = 'kabar-luring';
            el.style.cssText = 'position:fixed;left:50%;bottom:84px;transform:translateX(-50%);z-index:9999;max-width:92vw;padding:12px 16px;border-radius:12px;font:500 14px/1.4 system-ui,sans-serif;box-shadow:0 8px 24px rgba(15,23,42,.18);transition:opacity .3s';
            document.body.appendChild(el);
        }
        const warna = { ok: ['#ecfdf5', '#065f46'], awas: ['#fffbeb', '#92400e'], galat: ['#fef2f2', '#991b1b'] }[jenis || 'ok'];
        el.style.background = warna[0];
        el.style.color = warna[1];
        el.textContent = pesan;
        el.style.opacity = '1';
        clearTimeout(el._t);
        el._t = setTimeout(() => { el.style.opacity = '0'; }, 6000);
    }

    async function tokenBaru() {
        const res = await fetch('/admin/aplikasi/token', { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } });
        if (res.status === 401 || res.redirected) throw Object.assign(new Error('sesi'), { sesi: true });
        return (await res.json()).token;
    }

    function denganBatas(janji, ms) {
        return Promise.race([janji, new Promise((_, g) => setTimeout(() => g(new Error('lambat')), ms))]);
    }

    function dataForm(entri, token) {
        const fd = new FormData();
        for (const [k, v] of entri) {
            if (k === '_token') continue;
            fd.append(k, v);
        }
        if (token) fd.append('_token', token);
        return fd;
    }

    const nomorBaru = () => (window.crypto && crypto.randomUUID ? crypto.randomUUID() : Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12));
    /** Server sibuk atau sedang diperbarui: dicoba lagi nanti, bukan penolakan data. */
    const sibuk = res => [429, 500, 502, 503, 504].includes(res.status);

    async function masukAntrean(form, entri, alasan, nomor) {
        await simpan({
            nomor: nomor,
            action: form.action,
            method: 'POST',
            label: form.dataset.luringLabel || document.title.split('·')[0].trim(),
            ringkas: form.dataset.luringRingkas ? (form.querySelector(form.dataset.luringRingkas) || {}).value || '' : '',
            halaman: location.pathname,
            timestamp: Date.now(),
            entri: entri,
            status: 'menunggu',
            pesan: '',
        });
        berubah();
        kabar(alasan + ' Data disimpan di perangkat dan dikirim otomatis saat sinyal kembali.', 'awas');
        form.dispatchEvent(new CustomEvent('luring-tersimpan', { bubbles: true }));
        form.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = false; b.classList.remove('opacity-60'); });
    }

    // 1. Kirim formulir offline-ready (langsung bila ada sinyal, antre bila tidak).
    document.addEventListener('submit', async function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.classList.contains('offline-ready') || e.defaultPrevented) return;
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
        e.preventDefault();
        if (form._mengirim) return;
        const kunci = nyala => { form._mengirim = nyala; form.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = nyala; b.classList.toggle('opacity-60', nyala); }); };

        const fd = new FormData(form);
        if (e.submitter && e.submitter.name) fd.append(e.submitter.name, e.submitter.value);
        const entri = Array.from(fd.entries());
        const nomor = nomorBaru();

        if (!navigator.onLine) {
            return masukAntrean(form, entri, 'Tidak ada sinyal.', nomor);
        }

        kunci(true);
        let res;
        try {
            res = await denganBatas(fetch(form.action, {
                method: 'POST', body: fd, credentials: 'same-origin',
                headers: { 'X-Luring': 'kirim', 'X-Kiriman': nomor },
            }), BATAS_KIRIM_MS);
        } catch (err) {
            kunci(false);
            return masukAntrean(form, entri, 'Sinyal terlalu lemah.', nomor);
        }
        if (res.status === 429 || res.status >= 502) {
            kunci(false);
            return masukAntrean(form, entri, 'Server sedang sibuk.', nomor);
        }

        const jenis = res.headers.get('Content-Type') || '';
        if (jenis.includes('application/json')) {
            const j = await res.json().catch(() => ({}));
            kunci(false);
            // Sesi habis: data jangan hilang; simpan dulu, kirim setelah masuk lagi.
            if (j.sesi) return masukAntrean(form, entri, 'Sesi berakhir, silakan masuk lagi.', nomor);
            if (j.ok && form._buangDraf) form._buangDraf();
            if (j.arah) { location.href = j.arah; return; }
            if (j.pesan) kabar(j.pesan, j.ok ? 'ok' : 'galat');
            return;
        }
        // Jawaban berupa halaman (jarang): tampilkan apa adanya.
        const html = await res.text();
        document.open(); document.write(html); document.close();
    });

    // 2. Kirim antrean (otomatis saat online, atau lewat tombol "Kirim sekarang").
    async function kirimSemua(tampilkan) {
        if (sedangKirim) return;
        const isi = (await daftar()).filter(i => i.status !== 'gagal' || tampilkan === 'ulang');
        if (!isi.length) { perbaruiLencana(); return; }
        if (!navigator.onLine) { if (tampilkan) kabar('Belum ada sinyal. Data tetap aman di perangkat.', 'awas'); return; }

        sedangKirim = true;
        const teks = document.getElementById('universal-offline-text');
        if (teks) teks.innerText = 'Mengirim data…';
        let token, terkirim = 0, ditolak = 0, putus = false;
        try {
            token = await denganBatas(tokenBaru(), 15000);
        } catch (err) {
            sedangKirim = false;
            perbaruiLencana();
            if (err.sesi) kabar('Sesi berakhir. Masuk lagi, lalu data di perangkat dikirim otomatis.', 'galat');
            else if (tampilkan) kabar('Sinyal masih lemah. Dicoba lagi nanti.', 'awas');
            return;
        }

        for (const item of isi) {
            const entri = item.entri || Object.entries(item.data || {});
            // Simpanan dari versi lama belum bernomor: diberi sekali lalu dipakai terus.
            if (!item.nomor) { item.nomor = nomorBaru(); await simpan(item); }
            try {
                let res = await denganBatas(fetch(item.action, {
                    method: 'POST', body: dataForm(entri, token), credentials: 'same-origin',
                    headers: { 'X-Luring': 'antre', 'X-Kiriman': item.nomor, 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                }), BATAS_KIRIM_MS);
                if (res.status === 419) {
                    token = await tokenBaru();
                    res = await fetch(item.action, { method: 'POST', body: dataForm(entri, token), credentials: 'same-origin', headers: { 'X-Luring': 'antre', 'X-Kiriman': item.nomor, Accept: 'application/json' } });
                }
                // Galat 500 dicoba tiga kali sebelum ditandai ditolak, supaya antrean tidak tertahan selamanya.
                if (sibuk(res) && (res.status !== 500 || (item.coba = (item.coba || 0) + 1) < 3)) { await simpan(item); putus = true; break; }
                if (res.status === 401) { putus = true; kabar('Sesi berakhir. Masuk lagi untuk mengirim data di perangkat.', 'galat'); break; }
                const j = await res.json().catch(() => null);
                if (res.ok && (!j || j.ok !== false)) {
                    await toko('readwrite', s => s.delete(item.id));
                    terkirim++;
                } else {
                    const pesan = j ? (j.pesan || (j.errors ? Object.values(j.errors).flat().join(' ') : j.message)) : ('Ditolak server (' + res.status + ').');
                    await simpan(Object.assign(item, { status: 'gagal', pesan: pesan || 'Ditolak server.' }));
                    ditolak++;
                }
            } catch (err) {
                putus = true;
                break;
            }
        }
        sedangKirim = false;
        berubah();
        if (terkirim || ditolak) {
            kabar(terkirim + ' data terkirim' + (ditolak ? ', ' + ditolak + ' ditolak (lihat Beranda aplikasi)' : '') + (putus ? '; sisanya menunggu sinyal.' : '.'), ditolak ? 'awas' : 'ok');
        } else if (putus && tampilkan) {
            kabar('Sinyal putus saat mengirim. Dicoba lagi nanti.', 'awas');
        }
    }

    window.addEventListener('online', () => setTimeout(() => kirimSemua(false), 1500));
    setInterval(() => { if (navigator.onLine) kirimSemua(false); }, 60000);
    document.addEventListener('DOMContentLoaded', () => {
        perbaruiLencana();
        if (navigator.onLine) setTimeout(() => kirimSemua(false), 2000);
    });

    // Saat keluar akun: hapus salinan halaman di perangkat (antrean tetap disimpan).
    document.addEventListener('submit', e => {
        const f = e.target;
        if (f instanceof HTMLFormElement && /\/logout$/.test(f.action) && navigator.serviceWorker && navigator.serviceWorker.controller) {
            navigator.serviceWorker.controller.postMessage('keluar');
        }
        if (f instanceof HTMLFormElement && /\/logout$/.test(f.action)) {
            try { Object.keys(localStorage).filter(k => /^(draf-form|anggota-terakhir):/.test(k)).forEach(k => localStorage.removeItem(k)); } catch (err) { /* penyimpanan ditutup */ }
        }
    }, true);

    // Draf otomatis: formulir data-draf="nama" disimpan selagi diisi, supaya isian tidak hilang saat ada telepon
    // masuk atau aplikasi tertutup. Disimpan per pengguna, paling lama 7 hari, dan dihapus saat keluar akun.
    function pasangDraf(form) {
        const kunci = 'draf-form:' + (window.PENGGUNA || 0) + ':' + form.dataset.draf;
        const isian = () => Array.from(form.elements).filter(i => i.name && i.name !== '_token' && i.name !== '_method' && !['file', 'password', 'submit', 'button', 'hidden'].includes(i.type));
        const potret = () => isian().map(i => [i.name, i.type === 'checkbox' || i.type === 'radio' ? (i.checked ? 'on:' : 'off:') + i.value : i.value]);
        const awal = JSON.stringify(potret());
        let t, selesai = false;
        const buang = () => { selesai = true; clearTimeout(t); try { localStorage.removeItem(kunci); } catch (e) { /* penyimpanan ditutup */ } };
        const simpanDraf = () => {
            if (selesai) return;
            const kini = JSON.stringify(potret());
            try { kini === awal ? localStorage.removeItem(kunci) : localStorage.setItem(kunci, JSON.stringify({ waktu: Date.now(), isi: JSON.parse(kini) })); } catch (e) { /* penuh/ditutup */ }
        };
        const jadwalkan = () => { clearTimeout(t); t = setTimeout(simpanDraf, 600); };

        let lama = null;
        try { lama = JSON.parse(localStorage.getItem(kunci) || 'null'); } catch (e) { /* rusak: abaikan */ }
        // Halaman yang kembali dengan pesan galat sudah membawa isian terakhir dari server; draf tidak ditawarkan.
        if (lama && Date.now() - lama.waktu < 7 * 864e5 && !document.querySelector('.alert-danger')) {
            const kotak = document.createElement('div');
            kotak.className = 'alert alert-info';
            const teks = document.createElement('div');
            teks.className = 'flex-1';
            teks.textContent = 'Ada isian yang belum disimpan dari ' + new Date(lama.waktu).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) + '.';
            const tombol = (label, kerja) => { const b = document.createElement('button'); b.type = 'button'; b.className = 'font-semibold underline whitespace-nowrap'; b.textContent = label; b.onclick = () => { kerja(); kotak.remove(); }; return b; };
            kotak.append(teks, tombol('Lanjutkan', () => {
                const pakai = {};
                isian().forEach(i => {
                    const sama = lama.isi.filter(x => x[0] === i.name);
                    const n = pakai[i.name] = (pakai[i.name] ?? -1) + 1;
                    if (!sama[n]) return;
                    if (i.type === 'checkbox' || i.type === 'radio') i.checked = sama[n][1].startsWith('on:');
                    else i.value = sama[n][1];
                    if (i.type !== 'radio' || i.checked) ['input', 'change'].forEach(j => i.dispatchEvent(new Event(j, { bubbles: true })));
                });
                simpanDraf();
            }), tombol('Buang', () => { try { localStorage.removeItem(kunci); } catch (e) { /* ditutup */ } }));
            form.before(kotak);
        }
        form.addEventListener('input', jadwalkan);
        form.addEventListener('change', jadwalkan);
        addEventListener('pagehide', simpanDraf);
        form.addEventListener('luring-tersimpan', buang);
        form._buangDraf = buang;
    }
    document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('form[data-draf]').forEach(pasangDraf));

    window.AntreanLuring = { daftar, hapus, kirim: () => kirimSemua(true), kirimUlang: () => kirimSemua('ulang'), lencana: perbaruiLencana };
    window.syncAllOfflineData = () => kirimSemua(true);
})();
