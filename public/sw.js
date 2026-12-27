/*
 * Service worker SIM GPI Papua — dibuat tangguh untuk sinyal lemah (aplikasi Android / PWA).
 *  - Halaman: ambil dari jaringan; bila sinyal putus/terlalu lambat, pakai salinan terakhir di perangkat.
 *  - Pustaka dari CDN (Alpine, ikon, pembaca teks OCR beserta modelnya, pdf.js): disimpan sekali,
 *    sehingga Pindai KK/KTP tetap jalan tanpa sinyal setelah pernah dibuka sekali saat online.
 *  - Data yang dikirim saat offline diantre oleh /js/offlineManager.js (bukan di sini).
 */
const HALAMAN = 'simgpi-halaman-v5';
const PUSTAKA = 'simgpi-pustaka-v1';
const SIMPAN = [HALAMAN, PUSTAKA];

const PRECACHE_URLS = ['/manifest.json', '/aplikasi/ikon-192.png', '/js/offlineManager.js'];

// Host pustaka yang alamatnya berversi (aman disimpan lama). Model OCR diunduh dari salah satunya.
const HOST_PUSTAKA = [
    'cdn.jsdelivr.net', 'unpkg.com', 'cdnjs.cloudflare.com', 'code.jquery.com', 'fonts.googleapis.com', 'fonts.gstatic.com',
    'huggingface.co', 'cdn-lfs.huggingface.co', 'cas-bridge.xethub.hf.co', 'raw.githubusercontent.com', 'media.githubusercontent.com',
    'objects.githubusercontent.com', 'release-assets.githubusercontent.com', 'github.com', 'cdn.tailwindcss.com',
];

const TUNGGU_JARINGAN_MS = 7000;

self.addEventListener('install', event => {
    self.skipWaiting();
    event.waitUntil(caches.open(HALAMAN).then(c => c.addAll(PRECACHE_URLS)).catch(() => {}));
});

self.addEventListener('activate', event => {
    event.waitUntil((async () => {
        const nama = await caches.keys();
        await Promise.all(nama.filter(n => !SIMPAN.includes(n)).map(n => caches.delete(n)));
        await self.clients.claim();
    })());
});

// Halaman publik yang tautannya baru disentuh diambil lebih dulu, lalu dipakai sekali saat dibuka.
const siap = new Map();
const SIAP_MS = 30000;

// Saat keluar akun, salinan halaman (berisi data jemaat) dihapus dari perangkat.
self.addEventListener('message', event => {
    const alamat = event.data && event.data.siapkan;
    if (alamat) {
        const u = new URL(alamat);
        if (u.origin !== self.location.origin || u.pathname.startsWith('/admin')) return;
        const hasil = fetch(u.href, { credentials: 'same-origin', headers: { Accept: 'text/html' } })
            .then(res => (res.ok && ! res.redirected ? res : null)).catch(() => null);
        siap.set(u.href, { hasil, waktu: Date.now() });
        event.waitUntil(hasil);
    }
    if (event.data === 'keluar') event.waitUntil(caches.delete(HALAMAN));
});

self.addEventListener('fetch', event => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);

    if (url.origin !== self.location.origin) {
        if (HOST_PUSTAKA.some(h => url.hostname === h || url.hostname.endsWith('.' + h))) {
            event.respondWith(pustaka(req));
        }
        return;
    }

    const p = url.pathname;
    if (p.startsWith('/api/') || p.startsWith('/unduh/') || p.startsWith('/aplikasi/versi') || p.startsWith('/.well-known/')
        || p.startsWith('/admin/aplikasi/token') || p === '/logout') return;

    // Lampiran privat (SK, surat, bukti transaksi, …) tidak pernah disimpan di perangkat.
    if (/^\/storage\/(dokumen_pegawai|surat_masuk|surat_keluar|bukti_transaksi|bukti_transfer_liturgi|risalah_sidang|dokumen_aset|foto_aset|wadah)\//.test(p)) return;

    if (req.mode === 'navigate') {
        event.respondWith(halaman(req, url));
        return;
    }

    // Gaya, huruf, dan pustaka bersama: alamatnya berversi (?v= atau nomor versi), jadi cukup diunduh sekali.
    if (p.startsWith('/aset/')) {
        event.respondWith(pustaka(req));
        return;
    }

    // Foto unggahan: nama berkasnya unik, jadi salinan di perangkat langsung dipakai dan diperbarui di belakang.
    if (p.startsWith('/storage/') && /\.(png|jpe?g|webp|gif)$/i.test(p)) {
        event.respondWith(caches.open(HALAMAN).then(async c => {
            const salinan = await c.match(req);
            const baru = jaringanDulu(req, req);
            if (! salinan) return baru;
            event.waitUntil(baru.catch(() => {}));
            return salinan;
        }));
        return;
    }

    // Berkas statis situs ini (js/css/gambar), termasuk yang memakai ?v=…
    if (/\.(js|mjs|css|png|jpe?g|webp|svg|ico|woff2?|json)$/i.test(p)) {
        event.respondWith(jaringanDulu(req, req));
    }
    // Permintaan data lain (pencarian, pencocokan NIK) langsung ke jaringan.
});

/** Kunci cache halaman: tanpa penanda ?aplikasi=… (alamat pembuka aplikasi). */
function kunciHalaman(url) {
    const u = new URL(url);
    u.searchParams.delete('aplikasi');
    u.hash = '';
    return u.toString();
}

async function halaman(req, url) {
    const kunci = kunciHalaman(url);
    const cache = await caches.open(HALAMAN);

    const awal = siap.get(kunci);
    siap.delete(kunci);
    if (awal && Date.now() - awal.waktu < SIAP_MS && req.cache === 'default') {
        const res = await awal.hasil;
        if (res) {
            cache.put(kunci, res.clone());
            return res;
        }
    }

    const salinan = await cache.match(kunci);

    const jaringan = fetch(req).then(res => {
        // Hanya halaman biasa yang berhasil; halaman login/redirect tidak disimpan.
        if (res && res.status === 200 && res.type === 'basic' && !res.redirected) cache.put(kunci, res.clone());
        return res;
    });
    jaringan.catch(() => {});

    try {
        if (!salinan) return await jaringan;
        // Ada salinan: jangan biarkan pengguna menunggu sinyal lemah terlalu lama.
        return await Promise.race([
            jaringan,
            new Promise((_, gagal) => setTimeout(() => gagal(new Error('lambat')), TUNGGU_JARINGAN_MS)),
        ]);
    } catch (e) {
        if (salinan) return salinan;
        const beranda = await cache.match(new URL('/admin/aplikasi', self.location.origin).toString());
        if (beranda && url.pathname.startsWith('/admin')) return beranda;
        return halamanOffline();
    }
}

async function jaringanDulu(req, kunci) {
    const cache = await caches.open(HALAMAN);
    try {
        const res = await fetch(req);
        if (res && res.status === 200 && res.type === 'basic') cache.put(kunci, res.clone());
        return res;
    } catch (e) {
        const salinan = await cache.match(kunci);
        if (salinan) return salinan;
        throw e;
    }
}

async function pustaka(req) {
    const cache = await caches.open(PUSTAKA);
    const salinan = await cache.match(req);
    if (salinan) return salinan;
    const res = await fetch(req);
    if (res && (res.ok || res.type === 'opaque')) cache.put(req, res.clone()).catch(() => {});
    return res;
}

function halamanOffline() {
    const html = `<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tidak ada sinyal</title><style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#334155;display:grid;place-items:center;min-height:100vh;margin:0;padding:24px;text-align:center}
.k{max-width:340px}h1{font-size:18px;color:#14306e}button{margin-top:16px;background:#14306e;color:#fff;border:0;border-radius:3px;padding:14px 22px;font-size:16px;font-weight:600;width:100%}a{display:block;margin-top:16px;color:#14306e}</style></head>
<body><div class="k"><h1>Tidak ada sinyal</h1><p>Halaman ini belum pernah dibuka di perangkat ini, jadi belum tersimpan. Coba lagi saat sinyal kembali.</p>
<button onclick="location.reload()">Coba lagi</button><a href="/admin/aplikasi">Ke beranda aplikasi</a></div><script>addEventListener('online',()=>location.reload())<\/script></body></html>`;
    return new Response(html, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}
