/*
 * Penyusun Buku Sidang (Rakersis / Sidang Klasis) — berjalan di peramban dengan pdf-lib (MIT, gratis).
 *
 * - Menggabungkan PDF tiap bagian sesuai urutan daftar isi.
 * - Membuat halaman DAFTAR ISI (Times, titik-titik penuntun, nomor halaman rata kanan).
 * - Semua halaman diletakkan di kertas F4 (21,59 x 33 cm); halaman bukan F4 diperkecil/ditengahkan.
 * - Nomor halaman di tengah bawah, 1,5 cm dari tepi: romawi kecil (i, ii, …) untuk bagian awal,
 *   angka (1, 2, …) untuk isi. Sampul tidak bernomor.
 * - Opsi cetak bolak-balik: setiap bagian utama dimulai di halaman kanan (ganjil) dengan
 *   menyisipkan halaman kosong (dihitung, tanpa nomor tercetak).
 */
(function () {
    'use strict';

    const CM = 72 / 2.54;
    const F4 = { w: 21.59 * CM, h: 33 * CM };
    const MARGIN = { kiri: 4 * CM, kanan: 3 * CM, atas: 3 * CM, bawah: 3 * CM };
    const NOMOR_Y = 1.5 * CM;
    const TOLERANSI = 0.03;
    const DI = { judul: 14, ukuran: 12, baris: 18, jeda: 4, menjorok: 0.75 * CM, kolomNomor: 1.2 * CM, ruangJudul: 48 };

    function romawi(n) {
        if (n <= 0) return '';
        const t = [[1000, 'm'], [900, 'cm'], [500, 'd'], [400, 'cd'], [100, 'c'], [90, 'xc'], [50, 'l'], [40, 'xl'], [10, 'x'], [9, 'ix'], [5, 'v'], [4, 'iv'], [1, 'i']];
        let s = '';
        for (const [v, r] of t) while (n >= v) { s += r; n -= v; }
        return s;
    }

    function dekat(a, b) { return Math.abs(a - b) / b < TOLERANSI; }

    function ukuranTampak(page) {
        const { width, height } = page.getSize();
        const rot = (((page.getRotation().angle || 0) % 360) + 360) % 360;
        return rot === 90 || rot === 270 ? { w: height, h: width, rot, W: width, H: height } : { w: width, h: height, rot, W: width, H: height };
    }

    function apakahF4(w, h) {
        return dekat(Math.min(w, h), F4.w) && dekat(Math.max(w, h), F4.h);
    }

    function namaUkuran(w, h) {
        const a = Math.min(w, h), b = Math.max(w, h);
        if (dekat(a, 595.28) && dekat(b, 841.89)) return 'A4';
        if (dekat(a, 612) && dekat(b, 792)) return 'Letter';
        if (dekat(a, 612) && dekat(b, 1008)) return 'Legal';
        const cm = x => (x / CM).toFixed(1).replace('.', ',');
        return cm(a) + '×' + cm(b) + ' cm';
    }

    /** Periksa PDF sebelum diunggah: jumlah halaman & ukuran kertas. */
    async function periksaPdf(file) {
        const doc = await PDFLib.PDFDocument.load(await file.arrayBuffer(), { ignoreEncryption: true, updateMetadata: false });
        if (doc.isEncrypted) {
            const e = new Error('Berkas PDF ini dikunci (terenkripsi). Buka berkas, pilih Cetak → "Simpan sebagai PDF", lalu unggah hasilnya.');
            e.terkunci = true;
            throw e;
        }
        const bukan = {};
        doc.getPages().forEach(p => {
            const u = ukuranTampak(p);
            if (!apakahF4(u.w, u.h)) { const n = namaUkuran(u.w, u.h); bukan[n] = (bukan[n] || 0) + 1; }
        });
        const daftar = Object.entries(bukan).map(([n, c]) => c + ' hlm ' + n).join(', ');
        return { halaman: doc.getPageCount(), catatan: daftar ? 'Bukan F4: ' + daftar + ' (disesuaikan ke F4 saat disusun)' : '' };
    }

    function pengaman(font) {
        const set = new Set(font.getCharacterSet());
        const ganti = { '→': '->', '←': '<-', '…': '...', ' ': ' ' };
        return t => Array.from(String(t || '')).map(c => set.has(c.codePointAt(0)) ? c : (ganti[c] ?? '?')).join('');
    }

    function bungkus(teks, font, ukuran, lebar) {
        const kata = teks.split(/\s+/).filter(Boolean);
        const baris = [];
        let kini = '';
        for (let k of kata) {
            while (font.widthOfTextAtSize(k, ukuran) > lebar) {            // kata sangat panjang: potong
                let i = k.length - 1;
                while (i > 1 && font.widthOfTextAtSize(k.slice(0, i), ukuran) > lebar) i--;
                if (kini) { baris.push(kini); kini = ''; }
                baris.push(k.slice(0, i));
                k = k.slice(i);
            }
            const coba = kini ? kini + ' ' + k : k;
            if (font.widthOfTextAtSize(coba, ukuran) <= lebar) kini = coba;
            else { baris.push(kini); kini = k; }
        }
        if (kini || !baris.length) baris.push(kini);
        return baris;
    }

    /** Tata letak daftar isi: dibagi ke halaman-halaman F4. */
    function tataDaftarIsi(entri, font, aman) {
        const lebarIsi = F4.w - MARGIN.kiri - MARGIN.kanan;
        const tinggiBersih = F4.h - MARGIN.atas - MARGIN.bawah;
        const halaman = [[]];
        let sisa = tinggiBersih - DI.ruangJudul;
        entri.forEach(e => {
            const x0 = e.sub ? DI.menjorok : 0;
            const baris = bungkus(aman(e.judul), font, DI.ukuran, lebarIsi - x0 - DI.kolomNomor - 8);
            const tinggi = (e.sub ? 0 : DI.jeda) + baris.length * DI.baris;
            if (tinggi > sisa && halaman[halaman.length - 1].length) { halaman.push([]); sisa = tinggiBersih; }
            halaman[halaman.length - 1].push({ e, x0, baris, jeda: e.sub ? 0 : DI.jeda });
            sisa -= tinggi;
        });
        return halaman;
    }

    /**
     * Penomoran. Hasil: mulai[id] = label halaman awal tiap bagian; peta = urutan halaman fisik
     * ({ bagian: indeks|null, kosong, label, kelompok }); total = jumlah halaman fisik.
     */
    function hitungNomor(bagian, halamanDI, bolakBalik) {
        let fisik = 0, nDepan = 0, nIsi = 0, kelompokAkhir = 'sampul';
        const mulai = {}, peta = [];
        const tambah = (kel, idx, kosong) => {
            fisik++;
            if (kel === 'depan') nDepan++;
            if (kel === 'isi') nIsi++;
            peta.push({ bagian: idx, kosong, kelompok: kel, label: kel === 'depan' ? romawi(nDepan) : kel === 'isi' ? String(nIsi) : '' });
        };
        bagian.forEach((b, idx) => {
            const n = b.daftar_isi ? halamanDI : (b.jumlah_halaman || 0);
            if (bolakBalik && n > 0 && b.kelompok !== 'sampul' && !b.sub && fisik % 2 === 1) tambah(kelompokAkhir, null, true);
            mulai[b.id] = n > 0 ? (b.kelompok === 'depan' ? romawi(nDepan + 1) : b.kelompok === 'isi' ? String(nIsi + 1) : '') : '';
            for (let k = 0; k < n; k++) tambah(b.kelompok, idx, false);
            if (n > 0) kelompokAkhir = b.kelompok;
        });
        return { mulai, peta, total: fisik };
    }

    function gambarDaftarIsi(page, isiHalaman, pertama, nomorMulai, font, fontTebal, aman) {
        const kanan = F4.w - MARGIN.kanan;
        let y = F4.h - MARGIN.atas;
        if (pertama) {
            const judul = 'DAFTAR ISI';
            page.drawText(judul, { x: (MARGIN.kiri + kanan - fontTebal.widthOfTextAtSize(judul, DI.judul)) / 2, y: y - DI.judul, size: DI.judul, font: fontTebal });
            const hal = 'Halaman';
            page.drawText(hal, { x: kanan - font.widthOfTextAtSize(hal, 10), y: y - DI.ruangJudul + 14, size: 10, font });
            y -= DI.ruangJudul;
        }
        const lebarTitik = font.widthOfTextAtSize('. ', DI.ukuran);
        isiHalaman.forEach(({ e, x0, baris, jeda }) => {
            y -= jeda;
            baris.forEach((teks, i) => {
                y -= DI.baris;
                const x = MARGIN.kiri + x0;
                page.drawText(teks, { x, y: y + 4, size: DI.ukuran, font });
                if (i === baris.length - 1) {
                    const label = nomorMulai[e.id] || '';
                    const lebarLabel = font.widthOfTextAtSize(label, DI.ukuran);
                    const awalTitik = x + font.widthOfTextAtSize(teks, DI.ukuran) + 4;
                    const akhirTitik = kanan - Math.max(lebarLabel, 14) - 6;
                    const n = Math.floor((akhirTitik - awalTitik) / lebarTitik);
                    if (n > 0) page.drawText('. '.repeat(n), { x: akhirTitik - n * lebarTitik, y: y + 4, size: DI.ukuran, font });
                    page.drawText(label, { x: kanan - lebarLabel, y: y + 4, size: DI.ukuran, font });
                }
            });
        });
    }

    /** Letakkan satu halaman sumber (sudah di-embed) ke halaman F4 baru, memperhitungkan /Rotate. */
    function letakkan(out, emb, ukuran) {
        const mendatar = ukuran.w > ukuran.h;
        const tw = mendatar ? F4.h : F4.w, th = mendatar ? F4.w : F4.h;
        const s = Math.min(1, tw / ukuran.w, th / ukuran.h);
        const ox = (tw - ukuran.w * s) / 2, oy = (th - ukuran.h * s) / 2;
        const W = ukuran.W * s, H = ukuran.H * s;
        const posisi = {
            0: { x: ox, y: oy, r: 0 },
            90: { x: ox, y: oy + W, r: -90 },
            180: { x: ox + W, y: oy + H, r: -180 },
            270: { x: ox + H, y: oy, r: -270 },
        }[ukuran.rot] || { x: ox, y: oy, r: 0 };
        const page = out.addPage([tw, th]);
        page.drawPage(emb, { x: posisi.x, y: posisi.y, xScale: s, yScale: s, rotate: PDFLib.degrees(posisi.r) });
        return { page, diskalakan: s < 0.995, bukanF4: !apakahF4(ukuran.w, ukuran.h) };
    }

    async function susunBuku(cfg, bagian, bolakBalik, lapor) {
        const { PDFDocument, StandardFonts, PDFName, PDFString, rgb } = PDFLib;
        const out = await PDFDocument.create();
        const font = await out.embedFont(StandardFonts.TimesRoman);
        const fontTebal = await out.embedFont(StandardFonts.TimesRomanBold);
        const aman = pengaman(font);
        const catatan = [];

        // 1. Muat semua berkas bagian.
        const sumber = [];
        for (const b of bagian) {
            if (b.daftar_isi) { sumber.push(null); continue; }
            if (!b.berkas) throw new Error('"' + b.judul + '" belum diunggah.');
            lapor('Memuat: ' + b.judul);
            const res = await fetch(b.berkas, { credentials: 'same-origin' });
            if (!res.ok) throw new Error('Gagal memuat "' + b.judul + '" (kode ' + res.status + ').');
            const doc = await PDFDocument.load(await res.arrayBuffer(), { ignoreEncryption: true });
            if (doc.isEncrypted) throw new Error('"' + b.judul + '" terkunci (terenkripsi). Simpan ulang sebagai PDF biasa lalu unggah lagi.');
            sumber.push(doc);
        }
        const nyata = bagian.map((b, i) => Object.assign({}, b, { jumlah_halaman: b.daftar_isi ? 0 : sumber[i].getPageCount() }));

        // 2. Daftar isi & penomoran.
        const entri = nyata.filter(b => b.kelompok !== 'sampul');
        const tata = tataDaftarIsi(entri, font, aman);
        const nomor = hitungNomor(nyata, tata.length, bolakBalik);

        // 3. Halaman demi halaman.
        const terembed = {};
        const dalam = {};
        let iDI = 0;
        for (const p of nomor.peta) {
            let page;
            if (p.kosong) {
                page = out.addPage([F4.w, F4.h]);
            } else {
                const b = nyata[p.bagian];
                if (b.daftar_isi) {
                    page = out.addPage([F4.w, F4.h]);
                    gambarDaftarIsi(page, tata[iDI], iDI === 0, nomor.mulai, font, fontTebal, aman);
                    iDI++;
                } else {
                    if (!terembed[p.bagian]) {
                        lapor('Menata: ' + b.judul);
                        terembed[p.bagian] = await out.embedPages(sumber[p.bagian].getPages());
                        dalam[p.bagian] = 0;
                    }
                    const k = dalam[p.bagian]++;
                    const hasil = letakkan(out, terembed[p.bagian][k], ukuranTampak(sumber[p.bagian].getPage(k)));
                    page = hasil.page;
                    if (hasil.bukanF4 && !catatan.includes(b.judul)) catatan.push(b.judul);
                }
            }
            if (!p.kosong && p.label) {
                const { width } = page.getSize();
                const lebar = font.widthOfTextAtSize(p.label, 11);
                page.drawText(p.label, { x: (width - lebar) / 2, y: NOMOR_Y, size: 11, font, color: rgb(0, 0, 0) });
            }
        }

        // 4. Label halaman untuk penampil PDF (i, ii, … lalu 1, 2, …).
        try {
            const nums = [];
            let sebelum = null;
            nomor.peta.forEach((p, i) => {
                if (p.kelompok === sebelum) return;
                sebelum = p.kelompok;
                const gaya = p.kelompok === 'depan' ? { S: 'r' } : p.kelompok === 'isi' ? { S: 'D' } : { P: PDFString.of('Sampul ') };
                nums.push(i, out.context.obj(gaya));
            });
            out.catalog.set(PDFName.of('PageLabels'), out.context.obj({ Nums: nums }));
        } catch (e) { /* label halaman hanya pelengkap */ }

        out.setTitle(cfg.judulBuku);
        out.setCreator('SIM GPI Papua');
        lapor('Menyimpan berkas…');
        const bytes = await out.save({ useObjectStreams: true });
        return { bytes, total: nomor.total, mulai: nomor.mulai, catatan };
    }

    window.penyusunBuku = function (cfg) {
        return {
            bagian: cfg.bagian,
            bolehUbah: cfg.bolehUbah,
            bolakBalik: localStorage.getItem(cfg.kunci + '.bolakBalik') === '1',
            halamanDI: 1,
            mulai: {},
            total: 0,
            proses: false,
            log: '',
            galat: '',
            pesan: '',
            hasilUrl: null,
            catatanUkuran: [],
            siapTetapkan: cfg.sudahDisusun,
            unggahan: null,
            fontUkur: null,
            aman: t => t,

            async init() {
                if (window.PDFLib) {
                    try {
                        const doc = await PDFLib.PDFDocument.create();
                        this.fontUkur = await doc.embedFont(PDFLib.StandardFonts.TimesRoman);
                        this.aman = pengaman(this.fontUkur);
                    } catch (e) { /* pakai perkiraan */ }
                }
                this.hitung();
                this.$watch('bolakBalik', v => { localStorage.setItem(cfg.kunci + '.bolakBalik', v ? '1' : '0'); this.hitung(); });
            },

            hitung() {
                const entri = this.bagian.filter(b => b.kelompok !== 'sampul');
                this.halamanDI = this.fontUkur ? Math.max(1, tataDaftarIsi(entri, this.fontUkur, this.aman).length) : Math.max(1, Math.ceil(entri.length / 30));
                const n = hitungNomor(this.bagian, this.halamanDI, this.bolakBalik);
                this.mulai = n.mulai;
                this.total = n.total;
            },

            get belumSiap() { return this.bagian.filter(b => !b.daftar_isi && !b.berkas); },

            async kirimBerkas(ev) {
                const input = ev.target, form = input.form, file = input.files[0];
                if (!file) return;
                if (file.size > cfg.maksByte) {
                    alert('Berkas lebih dari ' + Math.round(cfg.maksByte / 1048576) + ' MB. Pindai ulang dengan resolusi 150–200 dpi atau kompres PDF-nya.');
                    input.value = '';
                    return;
                }
                if (!/\.pdf$/i.test(file.name) && file.type !== 'application/pdf') {
                    alert('Pilih berkas PDF.');
                    input.value = '';
                    return;
                }
                this.unggahan = form.dataset.bagian;
                if (window.PDFLib) {
                    try {
                        const hasil = await periksaPdf(file);
                        form.querySelector('[name=jumlah_halaman]').value = hasil.halaman;
                        form.querySelector('[name=catatan_ukuran]').value = hasil.catatan;
                    } catch (e) {
                        if (e.terkunci) { alert(e.message); input.value = ''; this.unggahan = null; return; }
                        if (!confirm('PDF ini tidak dapat dibaca untuk diperiksa (mungkin rusak). Tetap unggah?')) { input.value = ''; this.unggahan = null; return; }
                    }
                }
                window.ingatPosisi?.(form);
                form.submit();
            },

            async susun() {
                this.galat = ''; this.pesan = ''; this.catatanUkuran = [];
                if (!window.PDFLib) { this.galat = 'Pustaka penyusun PDF tidak termuat. Periksa koneksi internet lalu muat ulang halaman.'; return; }
                if (this.belumSiap.length) { this.galat = 'Belum diunggah: ' + this.belumSiap.map(b => b.judul).join('; ') + '. Unggah atau hapus bagian tersebut.'; return; }
                this.proses = true;
                try {
                    const hasil = await susunBuku(cfg, this.bagian, this.bolakBalik, t => { this.log = t; });
                    this.mulai = hasil.mulai;
                    this.total = hasil.total;
                    this.catatanUkuran = hasil.catatan;
                    const blob = new Blob([hasil.bytes], { type: 'application/pdf' });
                    if (this.hasilUrl) URL.revokeObjectURL(this.hasilUrl);
                    this.hasilUrl = URL.createObjectURL(blob);

                    if (this.bolehUbah) {
                        this.log = 'Mengunggah buku ke server (' + (blob.size / 1048576).toFixed(1) + ' MB)…';
                        const fd = new FormData();
                        fd.append('buku', blob, 'buku.pdf');
                        fd.append('jumlah_halaman', hasil.total);
                        const res = await fetch(cfg.simpanUrl, {
                            method: 'POST', body: fd, credentials: 'same-origin',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        });
                        if (res.ok) {
                            this.pesan = (await res.json()).pesan + ' Periksa pratinjau di bawah, lalu tekan "Tetapkan & Arsipkan".';
                            this.siapTetapkan = true;
                        } else if (res.status === 413) {
                            this.galat = 'Buku tersusun, tetapi terlalu besar untuk batas unggah server. Unduh buku dari pratinjau, lalu minta admin menaikkan batas upload_max_filesize/post_max_size.';
                        } else {
                            let p = '';
                            try { const j = await res.json(); p = j.message || Object.values(j.errors || {}).flat().join(' '); } catch (e) { /* */ }
                            this.galat = 'Buku tersusun tetapi gagal disimpan ke server (' + res.status + '). ' + p;
                        }
                    } else {
                        this.pesan = 'Buku tersusun (' + hasil.total + ' halaman).';
                    }
                } catch (e) {
                    this.galat = e.message || String(e);
                } finally {
                    this.proses = false;
                    this.log = '';
                }
            },
        };
    };
})();
