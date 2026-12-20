/*
 * Pengurai hasil OCR Kartu Keluarga (format Dukcapil) menjadi data keluarga.
 * Masukan: daftar kotak teks { text, box: { x, y, width, height } } dari ppu-paddle-ocr.
 * Keluaran: { nomor_kk, nama_kepala, alamat, anggota: [ { nama_lengkap, nik, ... } ] }.
 * Dipakai di halaman Pindai KK dan dapat diuji di Node (module.exports).
 */
(function (global) {
    'use strict';

    const rapat = (t) => String(t || '').replace(/\s+/g, ' ').trim();
    const huruf = (t) => rapat(t).toUpperCase().replace(/\s+/g, '');

    /** Angka hasil OCR: huruf yang mirip angka diganti, sisanya dibuang. */
    function angka(t) {
        return String(t || '').toUpperCase()
            .replace(/[OQDC]/g, '0').replace(/[IL|!]/g, '1').replace(/Z/g, '2').replace(/S/g, '5').replace(/B/g, '8').replace(/G/g, '6')
            .replace(/\D/g, '');
    }

    function siapkan(hasil) {
        return (hasil || []).filter((i) => i && i.box && rapat(i.text) !== '').map((i) => ({
            text: rapat(i.text),
            x: i.box.x, y: i.box.y, w: i.box.width, h: i.box.height,
            cx: i.box.x + i.box.width / 2, cy: i.box.y + i.box.height / 2,
        }));
    }

    function median(arr) {
        if (!arr.length) return 20;
        const s = [...arr].sort((a, b) => a - b);
        return s[Math.floor(s.length / 2)];
    }

    /** Kelompokkan kotak menjadi baris berdasarkan posisi vertikal. */
    function baris(items, toleransi) {
        const urut = [...items].sort((a, b) => a.cy - b.cy);
        const hasil = [];
        for (const it of urut) {
            const akhir = hasil[hasil.length - 1];
            if (akhir && Math.abs(it.cy - akhir.cy) <= toleransi) {
                akhir.items.push(it);
                akhir.cy = akhir.items.reduce((s, i) => s + i.cy, 0) / akhir.items.length;
            } else {
                hasil.push({ cy: it.cy, items: [it] });
            }
        }
        hasil.forEach((b) => b.items.sort((a, c) => a.x - c.x));
        return hasil;
    }

    const LABEL_KEPALA = [
        ['nama_kepala', /NAMAKEPALA|KEPALAKEL|N.{1,3}AKEPALA/],
        ['alamat', /^ALAMAT/],
        ['rt_rw', /^RT\/?RW|^RT\/?R\.?W|^RT.?RW$/],
        ['kode_pos', /KODEPOS/],
        ['desa', /DESA|KELURAHAN/],
        ['kecamatan', /KECAMATAN/],
        ['kabupaten', /KABUPATEN|^KOTA/],
        ['provinsi', /PROVINSI|PROPINSI/],
    ];

    const KOLOM_1 = [
        ['no', /^NO\.?$/],
        ['nama_lengkap', /NAMALENGKAP|LENGKAP/],
        ['nik', /^NIK$/],
        ['jenis_kelamin', /KELAMIN|ENISKEL/],
        ['tempat_lahir', /TEMPAT/],
        ['tanggal_lahir', /TANGGAL(LAHIR)?$|TGLLAHIR|GALLAHIR/],
        ['agama', /^AGAMA/],
        ['pendidikan_terakhir', /PENDIDIK|DIDIKAN/],
        ['pekerjaan_utama', /PEKERJ|KERJAAN/],
        ['golongan_darah', /GOLONGAN|DARAH|GOL\.?$/],
    ];

    const KOLOM_2 = [
        ['no', /^NO\.?$/],
        ['status_pernikahan', /STATUSPERKAWINAN|STATUSPERNIKAHAN/],
        ['tanggal_perkawinan', /TANGGALPERKAWINAN/],
        ['status_dalam_keluarga', /HUBUNGAN/],
        ['kewarganegaraan', /KEWARGANEGARAAN/],
        ['paspor', /PASPOR/],
        ['kitap', /KITAP|KITAS/],
        ['nama_ayah', /^AYAH$/],
        ['nama_ibu', /^IBU$/],
    ];

    /** Cari kotak judul kolom di sekitar baris judul. */
    function jangkar(items, daftar, yJudul, tinggi) {
        const hasil = {};
        for (const [kunci, pola] of daftar) {
            const cocok = items.filter((i) => i.cy >= yJudul - tinggi * 1.2 && i.cy <= yJudul + tinggi * 2.4 && pola.test(huruf(i.text)));
            if (cocok.length) {
                cocok.sort((a, b) => Math.abs(a.cy - yJudul) - Math.abs(b.cy - yJudul));
                hasil[kunci] = cocok[0].cx;
            }
        }
        return hasil;
    }

    /** Masukkan kotak-kotak satu baris ke kolom dengan jangkar terdekat. */
    function petakan(itemsBaris, jangkarKolom) {
        const kolom = Object.entries(jangkarKolom);
        const hasil = {};
        if (!kolom.length) return hasil;
        for (const it of itemsBaris) {
            let terbaik = null;
            let jarak = Infinity;
            for (const [kunci, cx] of kolom) {
                const d = Math.abs(it.cx - cx);
                if (d < jarak) { jarak = d; terbaik = kunci; }
            }
            hasil[terbaik] = hasil[terbaik] ? hasil[terbaik] + ' ' + it.text : it.text;
        }
        return hasil;
    }

    /** Tanggal lahir & jenis kelamin dari NIK (digit 7-12: DDMMYY, tanggal +40 untuk perempuan). */
    function uraiNik(nik) {
        if (!nik || nik.length !== 16) return null;
        let hari = parseInt(nik.substr(6, 2), 10);
        const bulan = parseInt(nik.substr(8, 2), 10);
        const yy = parseInt(nik.substr(10, 2), 10);
        const perempuan = hari > 40;
        if (perempuan) hari -= 40;
        if (hari < 1 || hari > 31 || bulan < 1 || bulan > 12) return null;
        const tahunKini = new Date().getFullYear() % 100;
        const tahun = (yy > tahunKini ? 1900 : 2000) + yy;
        const pad = (n) => String(n).padStart(2, '0');
        return { tanggal_lahir: `${tahun}-${pad(bulan)}-${pad(hari)}`, jenis_kelamin: perempuan ? 'Perempuan' : 'Laki-laki' };
    }

    /** "12-03-1978" atau "12/03/1978" (dengan salah baca OCR) menjadi "1978-03-12". */
    function tanggal(t) {
        const a = angka(t);
        if (a.length !== 8) return '';
        const d = a.substr(0, 2), m = a.substr(2, 2), y = a.substr(4, 4);
        if (+d < 1 || +d > 31 || +m < 1 || +m > 12 || +y < 1900) return '';
        return `${y}-${m}-${d}`;
    }

    const judulKapital = (t) => rapat(t).toLowerCase().replace(/(^|[\s'.\/-])(\p{L})/gu, (s, a, b) => a + b.toUpperCase());

    function jk(t) {
        const h = huruf(t);
        if (/^P|PEREM|WANITA/.test(h)) return 'Perempuan';
        if (/^L|LAKI/.test(h)) return 'Laki-laki';
        return '';
    }

    function hubungan(t) {
        const h = huruf(t);
        if (!h) return '';
        if (h.includes('KEPALA')) return 'Kepala Keluarga';
        if (h.includes('ISTRI') || h.includes('ISTERI')) return 'Istri';
        if (/^ANAK/.test(h)) return 'Anak';
        return 'Famili Lain';
    }

    function nikah(t) {
        const h = huruf(t);
        if (!h) return '';
        if (h.includes('BELUM')) return 'Belum Menikah';
        if (h.includes('CERAIMATI')) return 'Cerai Mati';
        if (h.includes('CERAI')) return 'Cerai Hidup';
        if (h.includes('KAWIN')) return 'Menikah';
        return '';
    }

    function darah(t) {
        const h = huruf(t).replace(/[+-]/g, '').replace(/^0$/, 'O');
        return ['A', 'B', 'AB', 'O'].includes(h) ? h : '';
    }

    function pendidikan(t) {
        const h = huruf(t);
        if (!h) return '';
        if (/STRATAIII|S3|DOKTOR/.test(h)) return 'Doktor (S3)';
        if (/STRATAII|S2|MAGISTER/.test(h)) return 'Magister (S2)';
        if (/DIPLOMAIV|STRATA|S1|SARJANA/.test(h)) return 'Sarjana (S1)';
        if (/DIPLOMA|AKADEMI/.test(h)) return 'Diploma (D1-D3)';
        if (/SLTA|SMA|SMK/.test(h)) return 'SMA/Sederajat';
        if (/SLTP|SMP/.test(h)) return 'SMP/Sederajat';
        if (/TAMATSD/.test(h) && !/BELUM/.test(h)) return 'SD/Sederajat';
        if (/BELUM|TIDAK/.test(h)) return 'Tidak/Belum Sekolah';
        return '';
    }

    /**
     * Koreksi kemiringan foto: kemiringan diperkirakan dari baris judul tabel (kata-kata judul
     * seharusnya sejajar), lalu posisi vertikal setiap kotak diluruskan.
     */
    function luruskan(items) {
        const cobaKelompok = (daftarPola) => {
            const titik = items.filter((i) => daftarPola.some((p) => p.test(huruf(i.text))));
            if (titik.length < 3) return null;
            const n = titik.length;
            const mx = titik.reduce((s, i) => s + i.cx, 0) / n;
            const my = titik.reduce((s, i) => s + i.cy, 0) / n;
            let atas = 0, bawah = 0;
            titik.forEach((i) => { atas += (i.cx - mx) * (i.cy - my); bawah += (i.cx - mx) ** 2; });
            return bawah ? atas / bawah : null;
        };
        // Judul tabel 1 lebih dulu; bila tidak terbaca, judul tabel 2.
        let miring = cobaKelompok(KOLOM_1.filter(([k]) => k !== 'no').map(([, p]) => p));
        if (miring === null || Math.abs(miring) > 0.2) miring = cobaKelompok(KOLOM_2.filter(([k]) => !['no', 'nama_ayah', 'nama_ibu', 'paspor', 'kitap'].includes(k)).map(([, p]) => p));
        if (miring === null || Math.abs(miring) > 0.2 || Math.abs(miring) < 0.002) return { items, miring: 0 };
        const x0 = Math.min(...items.map((i) => i.cx));
        return {
            items: items.map((i) => {
                const geser = miring * (i.cx - x0);
                return { ...i, y: i.y - geser, cy: i.cy - geser };
            }),
            miring,
        };
    }

    // ---------- Kosakata baku Dukcapil: salah baca OCR dicocokkan ke kata terdekat ----------
    const KATA_PEKERJAAN = ['BELUM/TIDAK BEKERJA', 'MENGURUS RUMAH TANGGA', 'PELAJAR/MAHASISWA', 'PENSIUNAN', 'PEGAWAI NEGERI SIPIL',
        'TENTARA NASIONAL INDONESIA', 'KEPOLISIAN RI', 'PERDAGANGAN', 'PETANI/PEKEBUN', 'PETERNAK', 'NELAYAN/PERIKANAN', 'INDUSTRI',
        'KONSTRUKSI', 'TRANSPORTASI', 'KARYAWAN SWASTA', 'KARYAWAN BUMN', 'KARYAWAN BUMD', 'KARYAWAN HONORER', 'BURUH HARIAN LEPAS',
        'BURUH TANI/PERKEBUNAN', 'BURUH NELAYAN/PERIKANAN', 'BURUH PETERNAKAN', 'PEMBANTU RUMAH TANGGA', 'TUKANG CUKUR', 'TUKANG LISTRIK',
        'TUKANG BATU', 'TUKANG KAYU', 'TUKANG SOL SEPATU', 'TUKANG LAS/PANDAI BESI', 'TUKANG JAHIT', 'TUKANG GIGI', 'PENATA RIAS',
        'PENATA BUSANA', 'PENATA RAMBUT', 'MEKANIK', 'SENIMAN', 'TABIB', 'PARAJI', 'PERANCANG BUSANA', 'PENTERJEMAH', 'IMAM MASJID',
        'PENDETA', 'PASTOR', 'WARTAWAN', 'USTADZ/MUBALIGH', 'JURU MASAK', 'PROMOTOR ACARA', 'ANGGOTA DPR-RI', 'ANGGOTA DPD', 'ANGGOTA BPK',
        'ANGGOTA DPRD PROVINSI', 'ANGGOTA DPRD KABUPATEN/KOTA', 'DOSEN', 'GURU', 'PILOT', 'PENGACARA', 'NOTARIS', 'ARSITEK', 'AKUNTAN',
        'KONSULTAN', 'DOKTER', 'BIDAN', 'PERAWAT', 'APOTEKER', 'PSIKIATER/PSIKOLOG', 'PENYIAR TELEVISI', 'PENYIAR RADIO', 'PELAUT',
        'PENELITI', 'SOPIR', 'PIALANG', 'PEDAGANG', 'PERANGKAT DESA', 'KEPALA DESA', 'BIARAWATI', 'WIRASWASTA', 'BUPATI', 'WAKIL BUPATI',
        'GUBERNUR', 'WALIKOTA', 'LAINNYA'];
    const KATA_PENDIDIKAN = ['TIDAK/BELUM SEKOLAH', 'BELUM TAMAT SD/SEDERAJAT', 'TAMAT SD/SEDERAJAT', 'SLTP/SEDERAJAT', 'SLTA/SEDERAJAT',
        'DIPLOMA I/II', 'AKADEMI/DIPLOMA III/S. MUDA', 'DIPLOMA IV/STRATA I', 'STRATA II', 'STRATA III'];
    const KATA_NIKAH = ['BELUM KAWIN', 'KAWIN', 'KAWIN TERCATAT', 'KAWIN BELUM TERCATAT', 'CERAI HIDUP', 'CERAI MATI', 'CERAI HIDUP TERCATAT', 'CERAI MATI TERCATAT'];
    const KATA_HUBUNGAN = ['KEPALA KELUARGA', 'SUAMI', 'ISTRI', 'ANAK', 'MENANTU', 'CUCU', 'ORANG TUA', 'MERTUA', 'FAMILI LAIN', 'PEMBANTU', 'LAINNYA'];
    const KATA_AGAMA = ['ISLAM', 'KRISTEN', 'KATHOLIK', 'KATOLIK', 'HINDU', 'BUDHA', 'BUDDHA', 'KONGHUCU', 'KEPERCAYAAN'];
    const KATA_JK = ['LAKI-LAKI', 'PEREMPUAN'];

    const inti = (t) => String(t || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
    function jarakEdit(a, b) {
        const m = a.length, n = b.length;
        let prev = Array.from({ length: n + 1 }, (_, j) => j);
        for (let i = 1; i <= m; i++) {
            const kini = [i];
            for (let j = 1; j <= n; j++) kini[j] = Math.min(prev[j] + 1, kini[j - 1] + 1, prev[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
            prev = kini;
        }
        return prev[n];
    }
    /** Kemiripan 0..1 (abaikan spasi & tanda baca). */
    function mirip(a, b) {
        const x = inti(a), y = inti(b);
        if (!x || !y) return 0;
        return 1 - jarakEdit(x, y) / Math.max(x.length, y.length);
    }
    function cocokKata(t, daftar, batas) {
        let terbaik = null, skor = 0;
        for (const k of daftar) { const s = mirip(t, k); if (s > skor) { skor = s; terbaik = k; } }
        return skor >= batas ? { kata: terbaik, skor } : null;
    }

    // Label dengan salah ketik OCR ("Alarmat", "Kecarnatan") dikenali lewat kemiripan.
    const LABEL_KEPALA_KATA = { nama_kepala: 'NAMA KEPALA KELUARGA', alamat: 'ALAMAT', rt_rw: 'RT/RW', kode_pos: 'KODE POS', desa: 'DESA/KELURAHAN',
        kecamatan: 'KECAMATAN', kabupaten: 'KABUPATEN/KOTA', provinsi: 'PROVINSI' };
    const LABEL_KTP_KATA = { nama: 'NAMA', ttl: 'TEMPAT/TGL LAHIR', jk: 'JENIS KELAMIN', darah: 'GOL. DARAH', alamat: 'ALAMAT', desa: 'KEL/DESA',
        kecamatan: 'KECAMATAN', agama: 'AGAMA', nikah: 'STATUS PERKAWINAN', pekerjaan: 'PEKERJAAN', wn: 'KEWARGANEGARAAN', berlaku: 'BERLAKU HINGGA' };
    function labelKabur(h, kata) {
        if (inti(h).length < 4) return null;
        let terbaik = null, skor = 0;
        for (const [k, v] of Object.entries(kata)) { const s = mirip(h, v); if (s > skor) { skor = s; terbaik = k; } }
        return skor >= 0.75 ? [terbaik] : null;
    }

    const POLA_TGL = /([0-9OQDCGILZSB]{2})\s*[-.\/,]\s*([0-9OQDCGILZSB]{2})\s*[-.\/,]\s*([0-9OQDCGILZSB]{4})/i;
    const adaTgl = (t) => POLA_TGL.test(t) || (/^\s*\d{8}\s*$/.test(t) && !!tanggal(t));
    /** Kotak NIK: sebagian besar angka, 12-18 digit (NIK yang salah baca tetap jadi baris, ditandai untuk diperiksa). */
    const miripNik = (t) => { const a = angka(t); const bersih = t.replace(/[\s.\-]/g, ''); return a.length >= 12 && a.length <= 18 && a.length >= bersih.length * 0.8 && !POLA_TGL.test(t); };
    const POLA_NOMOR_KOLOM = /^[\(\[{]\s*\d{1,2}\s*[\)\]}]?$|^\d{1,2}\s*[\)\]}]$/;

    /**
     * Penggaris kelengkungan: baris nomor kolom "(1) (2) ... (10)" seharusnya lurus.
     * Mengembalikan fungsi yang meluruskan posisi vertikal kotak di bagian tabel itu.
     */
    function penggaris(titik, tinggi) {
        let p = [...titik].sort((a, b) => a.cx - b.cx);
        if (p.length < 3) return null;
        const garis = (pts) => {
            const n = pts.length, mx = pts.reduce((s, i) => s + i.cx, 0) / n, my = pts.reduce((s, i) => s + i.cy, 0) / n;
            let atas = 0, bawah = 0;
            pts.forEach((i) => { atas += (i.cx - mx) * (i.cy - my); bawah += (i.cx - mx) ** 2; });
            const m = bawah ? atas / bawah : 0;
            return { m, mx, my };
        };
        let g = garis(p);
        p = p.filter((i) => Math.abs(i.cy - (g.my + g.m * (i.cx - g.mx))) < tinggi * 0.9);
        if (p.length < 3) return null;
        g = garis(p);
        if (Math.abs(g.m) > 0.2) return null;
        const f = (x) => {
            if (x <= p[0].cx) return p[0].cy + g.m * (x - p[0].cx);
            if (x >= p[p.length - 1].cx) return p[p.length - 1].cy + g.m * (x - p[p.length - 1].cx);
            for (let i = 0; i < p.length - 1; i++) {
                if (x >= p[i].cx && x <= p[i + 1].cx) {
                    const t = (x - p[i].cx) / ((p[i + 1].cx - p[i].cx) || 1);
                    return p[i].cy + t * (p[i + 1].cy - p[i].cy);
                }
            }
            return g.my;
        };
        return { f, base: g.my, m: g.m, mx: g.mx, y: g.my };
    }
    const geserY = (it, d) => ({ ...it, cy: it.cy - d, y: it.y - d });

    /** Pecah kotak yang menggabungkan dua sel (mis. "PEREMPUAN FAKFAK", "FAKFAK 17-07-1992"). */
    function pecah(items) {
        const hasil = [];
        const bagi = (it, kiri, kanan) => {
            const total = (kiri.length + kanan.length) || 1, wKiri = it.w * kiri.length / total;
            hasil.push({ ...it, text: rapat(kiri), w: wKiri, cx: it.x + wKiri / 2 });
            hasil.push({ ...it, text: rapat(kanan), x: it.x + wKiri, w: it.w - wKiri, cx: it.x + wKiri + (it.w - wKiri) / 2 });
        };
        for (const it of items) {
            let m;
            if ((m = it.text.match(/^(LAKI[\s-]*LAKI|PEREMPUAN)\s+(\S.*)$/i))) bagi(it, m[1], m[2]);
            else if ((m = it.text.match(/^(KRISTEN|ISLAM|KATOLIK|KATHOLIK|HINDU|BUDHA|BUDDHA)\s+(\S.*)$/i))) bagi(it, m[1], m[2]);
            else if ((m = it.text.match(/^(.*[A-Z]{2}.*?)[\s,]+([0-9OQDCILSBG]{2}\s*[-.\/]\s*[0-9OQDCILSBG]{2}\s*[-.\/]\s*\d{4})$/i))) bagi(it, m[1], m[2]);
            else if ((m = it.text.match(/^(\d{2}\s*[-.\/]\s*\d{2}\s*[-.\/]\s*\d{4})\s+(\S.*)$/))) bagi(it, m[1], m[2]);
            else if ((m = it.text.match(/^(.*[A-Z].*?)\s+(\d{15,17})$/i))) bagi(it, m[1], m[2]);
            else hasil.push(it);
        }
        return hasil;
    }

    const JUDUL_1 = /NAMALENGKAP|^NIK$|^JENIS$|KELAMIN|TEMPATLAHIR|^TEMPAT$|^TANGGAL(LAHIR)?$|^LAHIR$|^AGAMA$|^PENDIDIKAN$|PEKERJAAN$|GOLONGAN|^DARAH$|^DARA$|^NO\.?$/;
    const JUDUL_2 = /^NO\.?$|^STATUS$|STATUSPERKAW|^PERKAWINAN$|TANGGALPERKAW|HUBUNGAN|DALAMKEL|KEWARGANEGARA|DOKUMEN|IMIGRASI|PASPOR|KITAP|KITAS|ORANGTUA|^AYAH$|^IBU$/;

    // Judul kolom yang salah baca ("Status Perikawvinan") tetap dikenali sebagai judul, bukan isi.
    const JUDUL_1_KATA = ['NAMA LENGKAP', 'JENIS KELAMIN', 'TEMPAT LAHIR', 'TANGGAL LAHIR', 'PENDIDIKAN', 'JENIS PEKERJAAN', 'GOLONGAN DARAH'];
    const JUDUL_2_KATA = ['STATUS PERKAWINAN', 'TANGGAL PERKAWINAN', 'STATUS HUBUNGAN DALAM KELUARGA', 'STATUS HUBUNGAN', 'KEWARGANEGARAAN',
        'DOKUMEN IMIGRASI', 'NO. PASPOR', 'NO. KITAP', 'NAMA ORANG TUA'];
    const judulKabur = (t, daftar) => inti(t).length >= 6 && !!cocokKata(t, daftar, 0.8);

    /** Jenis isi sel tabel 1. */
    function jenisSel1(t) {
        const h = huruf(t);
        if (/^[-–—_.,:;|]+$/.test(h)) return 'kosong';
        if (JUDUL_1.test(h) || judulKabur(t, JUDUL_1_KATA)) return 'judul';
        if (miripNik(t)) return 'nik';
        if (adaTgl(t)) return 'tanggal';
        if (/^(LAK[I1L]|PEREM|PERFM|PFREM|PEREN)/.test(h) || cocokKata(t, KATA_JK, 0.7)) return 'jk';
        if (/^(A|B|AB|O|0)[+-]?$/.test(h) || /TIDAKTAHU/.test(h)) return 'darah';
        if (cocokKata(t, KATA_AGAMA, 0.75)) return 'agama';
        const pd = cocokKata(t, KATA_PENDIDIKAN, 0.7), pk = cocokKata(t, KATA_PEKERJAAN, 0.72);
        if (pd && (!pk || pd.skor >= pk.skor)) return 'pendidikan';
        if (pk) return 'pekerjaan';
        if (/^\d{1,2}[.,]?$/.test(h)) return 'nomor';
        return 'teks';
    }

    /** Jenis isi sel tabel 2. */
    function jenisSel2(t) {
        const h = huruf(t);
        if (/^[-–—_.,:;|]+$/.test(h)) return 'kosong';
        if (JUDUL_2.test(h) || judulKabur(t, JUDUL_2_KATA)) return 'judul';
        if (adaTgl(t)) return 'tanggal';
        if (/^WN[A-Z1]?$/.test(h) || /^W.I$/.test(h) || (h.length <= 4 && /^W/.test(h) && cocokKata(h, ['WNI', 'WNA'], 0.7))) return 'wn';
        const nk = cocokKata(t, KATA_NIKAH, 0.6), hb = cocokKata(t, KATA_HUBUNGAN, 0.6);
        if (nk && (!hb || nk.skor > hb.skor) && /KAW|CERAI|LUM|TERC|CAT/.test(h)) return 'nikah';
        if (hb && (inti(t).length <= 16)) return 'hubungan';
        if (nk) return 'nikah';
        if (/^\d{1,2}[.,]?$/.test(h)) return 'nomor';
        if (inti(t).length <= 3) return 'kosong';
        if (/[A-Z]{2,}/.test(h)) return 'teks';
        return 'kosong';
    }

    /** Baris data: kotak jangkar dikelompokkan per baris, lalu setiap kotak lain masuk ke baris terdekat. */
    function barisData(zona, jangkarFn, tinggi) {
        const baris0 = baris(zona.filter(jangkarFn), tinggi * 0.55);
        if (!baris0.length) return [];
        const pusat = baris0.map((b) => b.cy);
        const selisih = pusat.slice(1).map((c, i) => c - pusat[i]).filter((d) => d > tinggi * 0.5);
        const jarak = selisih.length ? median(selisih) : tinggi * 1.2;
        const hasil = baris0.map((b) => ({ cy: b.cy, items: [] }));
        for (const it of zona) {
            let k = -1, d = Infinity;
            hasil.forEach((b, i) => { const e = Math.abs(it.cy - b.cy); if (e < d) { d = e; k = i; } });
            if (k >= 0 && d < Math.max(jarak * 0.55, tinggi * 0.5)) hasil[k].items.push(it);
        }
        hasil.forEach((b) => b.items.sort((a, c) => a.x - c.x));
        return hasil;
    }

    const gabung = (arr) => rapat(arr.map((i) => i.text).join(' '));

    /**
     * Rapikan ejaan nama dengan nama lain di kartu yang sama: nama kepala (huruf besar di atas),
     * kolom ayah/ibu, dan nama di bawah tanda tangan sering memuat orang yang sama.
     */
    function rapikanNama(keluaran, kolamTambahan) {
        const semuaNama = [keluaran.nama_kepala, ...keluaran.anggota.flatMap((a) => [a.nama_lengkap, a.nama_ayah, a.nama_ibu]), ...kolamTambahan]
            .map((n) => rapat(n).toUpperCase()).filter((n) => n.length >= 3);
        // Kata yang dikenal (marga, nama yang berulang) untuk memperbaiki spasi.
        const hitung = {};
        semuaNama.forEach((n) => new Set(n.split(' ')).forEach((k) => { if (k.length >= 3) hitung[k] = (hitung[k] || 0) + 1; }));
        // Kata dikenal: minimal 4 huruf, muncul di dua nama atau lebih, atau marga (kata terakhir) nama lengkap.
        const dikenal = Object.keys(hitung).filter((k) => k.length >= 4 && (hitung[k] >= 2 || semuaNama.some((n) => n.split(' ').length >= 2 && n.split(' ').slice(-1)[0] === k)));
        const spasi = (nama) => {
            let kata = rapat(nama).toUpperCase().split(' ').filter(Boolean);
            // "LESIL OLO" → "LESILOLO" bila gabungannya kata yang dikenal; "MEICHEL YN" → "MEICHELYN" (potongan tanpa huruf hidup).
            for (let i = 0; i < kata.length - 1; i++) {
                const g = kata[i] + kata[i + 1];
                if (dikenal.includes(g) && (!dikenal.includes(kata[i + 1]) || hitung[g] > hitung[kata[i + 1]])) { kata.splice(i, 2, g); i--; }
            }
            kata = kata.reduce((acc, k) => {
                if (acc.length && k.length >= 2 && k.length <= 3 && !/[AEIOU]/.test(k)) acc[acc.length - 1] += k; else acc.push(k);
                return acc;
            }, []);
            // "VALERIALESILOLO" → "VALERIA LESILOLO".
            return kata.flatMap((k) => {
                for (const d of [...dikenal].sort((a, b) => b.length - a.length)) {
                    if (dikenal.includes(k) && hitung[d] <= hitung[k]) continue;
                    if (k !== d && (k.length >= d.length + 3 || k.length === d.length + 1) && k.endsWith(d)) return [k.slice(0, -d.length), d];
                    if (k !== d && k.length >= d.length + 3 && k.startsWith(d)) return [d, k.slice(d.length)];
                }
                return [k];
            }).join(' ');
        };
        const kolam = semuaNama.map(spasi);
        const anggotaLain = (i) => keluaran.anggota.filter((_, j) => j !== i).map((a) => spasi(a.nama_lengkap));
        const pilih = (nama, lawan) => {
            if (!nama) return nama;
            const n = spasi(nama);
            const calon = kolam.filter((p) => mirip(p, n) >= 0.82 && !lawan.some((l) => l !== n && mirip(p, l) > mirip(p, n)));
            const suara = {};
            calon.forEach((p) => { suara[p] = (suara[p] || 0) + 1; });
            let terbaik = n, skor = (suara[n] || 0) * 10 + n.split(' ').length;
            for (const [p, s] of Object.entries(suara)) { const sk = s * 10 + p.split(' ').length; if (sk > skor) { skor = sk; terbaik = p; } }
            return judulKapital(terbaik);
        };
        keluaran.nama_kepala = pilih(keluaran.nama_kepala, []);
        keluaran.anggota.forEach((a, i) => {
            a.nama_lengkap = pilih(a.nama_lengkap, anggotaLain(i));
            a.nama_ayah = pilih(a.nama_ayah, []);
            a.nama_ibu = pilih(a.nama_ibu, []);
        });
    }

    function urai(hasilOcr) {
        let items = siapkan(hasilOcr).map((i) => ({ ...i, text: i.text.replace(/^RT\s*[:;.,]\s*RW/i, 'RT/RW') }));
        const tinggi = median(items.map((i) => i.h));
        const keluaran = { nomor_kk: '', nama_kepala: '', alamat: '', anggota: [], catatan: [], miring: 0 };
        if (!items.length) {
            keluaran.catatan.push('Tidak ada teks yang terbaca. Foto ulang dengan cahaya cukup dan kartu memenuhi layar.');
            return keluaran;
        }

        // --- Bagian kartu (posisi mentah): judul tabel 1, judul tabel 2, kaki kartu.
        // Judul tabel 1: "Nama Lengkap" (toleran salah baca), cadangan judul "NIK" atau tepat di atas baris NIK pertama.
        const cariJudul1 = (arr) => {
            const j = arr.find((i) => /LENGKAP|LENGKA$|NAMALENG|NARNALENG/.test(huruf(i.text)))
                || arr.find((i) => /^NIK$/.test(huruf(i.text)));
            if (j) return j;
            const nik = arr.filter((i) => miripNik(i.text) && angka(i.text).length <= 17).sort((a, b) => a.cy - b.cy)[1];
            return nik ? { ...nik, text: '', cy: nik.cy - tinggi * 3 } : null;
        };
        const cariJudul2 = (arr, j1) => arr.find((i) => /STATUSPERKAW|PERKAWINAN|HUBUNGAN|KEWARGANEGARAAN|ORANGTUA|IMIGRASI/.test(huruf(i.text)) && (!j1 || i.cy > j1.cy + tinggi * 3));
        let j1 = cariJudul1(items);
        let j2 = cariJudul2(items, j1);

        // --- Luruskan: penggaris dari baris nomor kolom (1)…(10) dan (10)…(17); cadangan: kemiringan judul.
        const nomorKolom = items.filter((i) => POLA_NOMOR_KOLOM.test(i.text.replace(/\s/g, '')) && (!j1 || i.cy > j1.cy - tinggi));
        const ambilBarisNomor = (arr) => { const b = baris(arr, tinggi * 1.2).sort((a, c) => c.items.length - a.items.length)[0]; return b ? b.items : []; };
        const p1 = penggaris(ambilBarisNomor(nomorKolom.filter((i) => !j2 || i.cy < j2.cy)), tinggi);
        const p2 = j2 ? penggaris(ambilBarisNomor(nomorKolom.filter((i) => i.cy > j2.cy)), tinggi) : null;
        const batas12 = j2 ? j2.cy - tinggi : Infinity;
        if (p1 || p2) {
            items = items.map((it) => {
                const p = it.cy < batas12 ? (p1 || p2) : (p2 || p1);
                // Di atas tabel (data kepala) cukup kemiringan rata-rata; di dalam tabel ikut lengkung kertas.
                const d = (j1 && it.cy < j1.cy - tinggi) ? p.m * (it.cx - p.mx) : p.f(it.cx) - p.base;
                return geserY(it, d);
            });
            keluaran.miring = Math.round(Math.atan((p1 || p2).m) * 1800 / Math.PI) / 10;
        } else {
            const l = luruskan(items);
            items = l.items;
            keluaran.miring = Math.round(Math.atan(l.miring) * 1800 / Math.PI) / 10;
        }
        items = pecah(items);
        j1 = cariJudul1(items);
        j2 = cariJudul2(items, j1);
        const yJudul1 = j1 ? j1.cy : Infinity;
        const kaki = items.filter((i) => /DIKELUARKAN|DINASKEPENDUDUKAN|PENCATATANSIPIL|TANDATANGAN|CAPJEMPOL|DITANDATANGANI/.test(huruf(i.text)) && (!j2 || i.cy > j2.cy));
        const yKaki = kaki.length ? Math.min(...kaki.map((i) => i.cy)) : Infinity;

        // --- Nomor KK: deretan 16 angka di atas tabel.
        const atas = items.filter((i) => i.cy < yJudul1 - tinggi * 0.5).sort((a, b) => a.cy - b.cy);
        for (const it of atas) {
            const a = angka(it.text.replace(/^N[O0]\.?/i, ''));
            if (a.length >= 15 && a.length <= 17 && !/NAMA|ALAMAT/.test(huruf(it.text))) { keluaran.nomor_kk = a.substr(0, 16); break; }
        }

        // --- Data kepala: setiap isian dipasangkan dengan label di kolom kirinya yang paling dekat barisnya.
        const label = [];
        for (const it of atas) {
            const h = huruf(it.text.split(':')[0]);
            const cocok = LABEL_KEPALA.find(([, p]) => p.test(h)) || labelKabur(h, LABEL_KEPALA_KATA);
            if (cocok && !label.some((l) => l.kunci === cocok[0])) label.push({ kunci: cocok[0], it });
        }
        const kelompokX = [];
        for (const l of label) {
            const g = kelompokX.find((k) => Math.abs(k.x - l.it.x) < tinggi * 4);
            if (g) g.label.push(l); else kelompokX.push({ x: l.it.x, label: [l] });
        }
        const isian = {};
        label.forEach(({ kunci, it }) => { isian[kunci] = it.text.includes(':') ? [{ x: it.x + it.w, text: it.text.split(':').slice(1).join(':') }] : []; });
        for (const it of atas) {
            if (label.some((l) => l.it === it) || angka(it.text).length >= 15 || /KARTUKELUARGA|REPUBLIK/.test(huruf(it.text))) continue;
            const kiri = kelompokX.filter((k) => k.x < it.x).sort((a, b) => b.x - a.x)[0];
            if (!kiri) continue;
            let dekat = null, jarak = Infinity;
            for (const l of kiri.label) { const d = Math.abs(l.it.cy - it.cy); if (d < jarak) { jarak = d; dekat = l; } }
            if (dekat && jarak < tinggi * 0.8) isian[dekat.kunci].push({ x: it.x, text: it.text });
        }
        const kepala = {};
        for (const [kunci, bagian] of Object.entries(isian)) {
            kepala[kunci] = rapat(bagian.sort((a, b) => a.x - b.x).map((b) => b.text).join(' ').replace(/^\s*[:;]\s*/, '').replace(/\s+:\s*/g, ' '));
        }
        keluaran.nama_kepala = judulKapital(kepala.nama_kepala || '');
        const rtrw = kepala.rt_rw ? 'RT/RW ' + kepala.rt_rw.replace(/\s+/g, '') : '';
        keluaran.alamat = [kepala.alamat, rtrw, kepala.desa, kepala.kecamatan, kepala.kabupaten, kepala.provinsi]
            .filter(Boolean).map((t) => t === rtrw ? t : judulKapital(t)).join(', ').replace(/\.(?=[A-Za-z])/g, '. ');

        // --- Tabel 1: baris ditentukan oleh NIK / tanggal lahir / jenis kelamin.
        const nomor1 = items.filter((i) => POLA_NOMOR_KOLOM.test(i.text.replace(/\s/g, '')) && i.cy > yJudul1 - tinggi && (!j2 || i.cy < j2.cy));
        const yNomor1 = nomor1.length ? median(nomor1.map((i) => i.cy)) : yJudul1;
        const yAkhir1 = j2 ? j2.cy - tinggi * 0.8 : yKaki;
        const zona1 = items.filter((i) => i.cy > Math.max(yNomor1, yJudul1) + tinggi * 0.45 && i.cy < yAkhir1 && !POLA_NOMOR_KOLOM.test(i.text.replace(/\s/g, '')))
            .map((i) => ({ ...i, jenis: jenisSel1(i.text) }));
        const baris1 = barisData(zona1, (i) => ['nik', 'tanggal', 'jk'].includes(i.jenis), tinggi)
            .filter((b) => b.items.some((i) => ['nik', 'tanggal', 'jk'].includes(i.jenis)));
        const anggota = [];
        for (const b of baris1) {
            const isi = b.items.filter((i) => i.jenis !== 'kosong' && i.jenis !== 'judul');
            const satu = (j) => isi.find((i) => i.jenis === j);
            const nik = satu('nik'), tgl = isi.find((i) => i.jenis === 'tanggal' && tanggal(i.text)) || satu('tanggal'), jkI = satu('jk');
            const agama = satu('agama'), pend = satu('pendidikan'), kerja = satu('pekerjaan'), dar = satu('darah');
            const batasNama = (nik || jkI || tgl || { x: Infinity }).x;
            const teks = isi.filter((i) => i.jenis === 'teks' || (i.jenis === 'nomor' && i.x > batasNama));
            const nama = isi.filter((i) => i.jenis === 'teks' && i.cx < batasNama);
            const xTempat0 = jkI ? jkI.x + jkI.w * 0.5 : (nik ? nik.x + nik.w * 0.5 : batasNama);
            const tempat = teks.filter((i) => i.cx > xTempat0 && i.cx < (tgl ? tgl.cx : Infinity) && !nama.includes(i));
            const xKerja0 = Math.max(...[tgl, agama, pend].filter(Boolean).map((i) => i.x + i.w * 0.5), -Infinity);
            const kerjaTeks = kerja ? null : teks.filter((i) => i.cx > xKerja0 && !tempat.includes(i) && !nama.includes(i) && (!dar || i.x < dar.x));

            let nikA = angka(nik ? nik.text : '').substr(0, 16);
            const dariNik = uraiNik(nikA);
            const tglKolom = tgl ? tanggal(tgl.text) : '';
            anggota.push({
                nama_lengkap: judulKapital(gabung(nama).replace(/^\d{1,2}[.,]?\s+/, '')),
                nik: nikA,
                jenis_kelamin: jk(jkI ? jkI.text : '') || (dariNik ? dariNik.jenis_kelamin : ''),
                tempat_lahir: judulKapital(gabung(tempat)),
                tanggal_lahir: tglKolom || (dariNik ? dariNik.tanggal_lahir : ''),
                agama: agama ? judulKapital(cocokKata(agama.text, KATA_AGAMA, 0.75).kata) : '',
                pendidikan_terakhir: pend ? pendidikan(cocokKata(pend.text, KATA_PENDIDIKAN, 0.7).kata) : '',
                pekerjaan_utama: kerja ? judulKapital(cocokKata(kerja.text, KATA_PEKERJAAN, 0.72).kata) : judulKapital(gabung(kerjaTeks || [])),
                golongan_darah: dar ? darah(dar.text) : '',
                status_pernikahan: '', status_dalam_keluarga: '', nama_ayah: '', nama_ibu: '',
                dari_nik: !tglKolom && !!dariNik,
                _tglKolom: tglKolom, _jkKolom: jk(jkI ? jkI.text : ''),
            });
        }

        // --- Tabel 2: status perkawinan, hubungan, orang tua; baris ke-n = anggota ke-n.
        if (j2 && anggota.length) {
            const nomor2 = items.filter((i) => POLA_NOMOR_KOLOM.test(i.text.replace(/\s/g, '')) && i.cy > j2.cy);
            // Tanpa baris nomor kolom: mulai dari judul tabel; kotak judul dibuang menurut isinya.
            const yNomor2 = nomor2.length ? median(nomor2.map((i) => i.cy)) : j2.cy - tinggi;
            const zona2 = items.filter((i) => i.cy > yNomor2 + tinggi * 0.45 && i.cy < yKaki - tinggi * 0.5 && !POLA_NOMOR_KOLOM.test(i.text.replace(/\s/g, '')))
                .map((i) => ({ ...i, jenis: jenisSel2(i.text) })).filter((i) => i.jenis !== 'judul');
            // Posisi kolom ayah & ibu dari judul "Ayah"/"Ibu" atau nomor (16)/(17).
            const judulBawah = items.filter((i) => i.cy > j2.cy - tinggi && i.cy < yNomor2 + tinggi);
            const xAyah = (judulBawah.find((i) => /^AYAH$/.test(huruf(i.text))) || nomor2.find((i) => angka(i.text) === '16') || {}).cx;
            const xIbu = (judulBawah.find((i) => /^IBU$/.test(huruf(i.text))) || nomor2.find((i) => angka(i.text) === '17') || {}).cx;
            const xKw = (judulBawah.find((i) => /KEWARGANEGARA/.test(huruf(i.text))) || nomor2.find((i) => angka(i.text) === '13') || {}).cx;
            const baris2 = barisData(zona2, (i) => ['nikah', 'hubungan', 'wn'].includes(i.jenis) || (i.jenis === 'teks' && rapat(i.text).includes(' ')), tinggi)
                .filter((b) => b.items.some((i) => ['nikah', 'hubungan', 'wn', 'teks'].includes(i.jenis)));
            baris2.slice(0, anggota.length).forEach((b, n) => {
                const a = anggota[n];
                const nk = b.items.find((i) => i.jenis === 'nikah'), hb = b.items.find((i) => i.jenis === 'hubungan'), wn = b.items.find((i) => i.jenis === 'wn');
                if (nk) a.status_pernikahan = nikah(cocokKata(nk.text, KATA_NIKAH, 0.6)?.kata || nk.text);
                if (hb) a.status_dalam_keluarga = hubungan(cocokKata(hb.text, KATA_HUBUNGAN, 0.6)?.kata || hb.text);
                const xMulai = Math.max(...[nk, hb, wn].filter(Boolean).map((i) => i.x + i.w), -Infinity);
                // Nama orang tua hanya dari kolom ayah/ibu (sisi kanan kolom kewarganegaraan).
                const xNama = xKw !== undefined && xAyah !== undefined ? xKw + (xAyah - xKw) * 0.45 : xMulai - tinggi;
                const nama = b.items.filter((i) => i.jenis === 'teks' && (xKw !== undefined && xAyah !== undefined ? i.cx > xNama : i.x >= xNama));
                if (xAyah !== undefined && xIbu !== undefined) {
                    const tengah = (xAyah + xIbu) / 2 - (xIbu - xAyah) * 0.25;
                    a.nama_ayah = judulKapital(gabung(nama.filter((i) => i.x < tengah)));
                    a.nama_ibu = judulKapital(gabung(nama.filter((i) => i.x >= tengah)));
                } else {
                    a.nama_ayah = judulKapital(nama[0] ? nama[0].text : '');
                    a.nama_ibu = judulKapital(nama.slice(1).map((i) => i.text).join(' '));
                }
            });
        }

        // --- Ejaan nama dicocokkan silang dengan nama lain di kartu (kepala, ayah/ibu, tanda tangan).
        const namaKaki = items.filter((i) => i.cy > yKaki - tinggi && /^[A-Z.'\s]+$/i.test(i.text) && rapat(i.text).split(' ').length >= 2 && !/KEPALA|DINAS|PENCATATAN|TANDA|DOKUMEN|SERTIFIKAT/i.test(i.text)).map((i) => i.text);
        keluaran.anggota = anggota;
        rapikanNama(keluaran, namaKaki);
        // Tempat lahir: ejaan terbanyak di antara anggota & kabupaten di kepala kartu ("Facfak" → "Fakfak").
        const tempatKolam = [...anggota.map((a) => a.tempat_lahir), judulKapital(kepala.kabupaten || ''), judulKapital(kepala.kabupaten || '')].filter(Boolean);
        anggota.forEach((a) => {
            if (!a.tempat_lahir) return;
            const suara = {};
            tempatKolam.filter((t) => mirip(t, a.tempat_lahir) >= 0.7).forEach((t) => { suara[t] = (suara[t] || 0) + 1; });
            const [terbaik, n] = Object.entries(suara).sort((x, y) => y[1] - x[1])[0] || [a.tempat_lahir, 0];
            if (n >= 2) a.tempat_lahir = terbaik;
        });

        // --- Pemeriksaan silang NIK.
        const awalKk = keluaran.nomor_kk.length === 16 ? keluaran.nomor_kk.slice(0, 6) : '';
        anggota.forEach((a) => {
            if (awalKk && a.nik.length === 16 && a.nik.slice(0, 6) !== awalKk && jarakEdit(a.nik.slice(0, 6), awalKk) === 1
                && anggota.some((b) => b !== a && b.nik.slice(0, 6) === awalKk)) {
                a.nik = awalKk + a.nik.slice(6);
                keluaran.catatan.push(`Kode wilayah NIK ${a.nama_lengkap || ''} diperbaiki mengikuti No. KK; mohon periksa.`);
            }
            delete a._tglKolom; delete a._jkKolom;
        });
        keluaran.catatan.push(...catatanNik(anggota));
        if (!anggota.length) keluaran.catatan.push('Baris anggota keluarga tidak terbaca. Pastikan seluruh tabel terlihat jelas, cahaya merata, dan kertas tidak terlipat.');
        if (keluaran.nomor_kk && keluaran.nomor_kk.length !== 16) keluaran.catatan.push('No. KK tidak lengkap terbaca; mohon periksa.');
        return keluaran;
    }

    // ===================== KTP elektronik =====================

    const LABEL_KTP = [
        ['nik', /^NIK$/],
        ['nama', /^NAMA$/],
        ['ttl', /TEMPAT|TGLLAHIR|^LAHIR/],
        ['jk', /KELAMIN|^JENISKEL/],
        ['darah', /DARAH|^GOL\.?$/],
        ['alamat', /^ALAMAT$/],
        ['rt_rw', /^RT\/?RW$|^RT\/?R\.?W$/],
        ['desa', /DESA|^KEL\/?/],
        ['kecamatan', /KECAMATAN/],
        ['agama', /^AGAMA$/],
        ['nikah', /PERKAWINAN|^STATUSPERKAW/],
        ['pekerjaan', /^PEKERJAAN$/],
        ['wn', /KEWARGANEGARAAN/],
        ['berlaku', /BERLAKU/],
    ];
    const KOLOM_KIRI_KTP = ['nik', 'nama', 'ttl', 'jk', 'alamat', 'agama', 'nikah', 'pekerjaan', 'wn', 'berlaku'];
    const POLA_TANGGAL = POLA_TGL;

    /**
     * Urai foto KTP elektronik. Label (NIK, Nama, ...) membentuk kolom kiri; kemiringan foto diperkirakan
     * dari kolom label itu, lalu setiap isian dipasangkan dengan label di barisnya.
     * Keluaran: { nik, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin, golongan_darah,
     *             alamat, agama, status_pernikahan, pekerjaan_utama, kewarganegaraan, catatan[] }
     */
    function uraiKtp(hasilOcr) {
        let items = siapkan(hasilOcr);
        const keluaran = { nik: '', nama_lengkap: '', tempat_lahir: '', tanggal_lahir: '', jenis_kelamin: '', golongan_darah: '',
            alamat: '', agama: '', status_pernikahan: '', pekerjaan_utama: '', kewarganegaraan: '', catatan: [], miring: 0, dari_nik: false };
        if (!items.length) {
            keluaran.catatan.push('Tidak ada teks yang terbaca. Foto ulang dengan cahaya cukup dan kartu memenuhi layar.');
            return keluaran;
        }
        const tinggi = median(items.map((i) => i.h));
        const kenali = (it) => {
            const h = huruf(it.text.split(':')[0]);
            const c = LABEL_KTP.find(([, p]) => p.test(h)) || labelKabur(h, LABEL_KTP_KATA);
            return c ? c[0] : null;
        };

        // --- Kemiringan dari kolom label kiri: x = a + m*y  →  baris miring dy/dx = -m.
        const kiri = items.filter((i) => KOLOM_KIRI_KTP.includes(kenali(i)));
        let m = 0;
        if (kiri.length >= 4) {
            const n = kiri.length, my = kiri.reduce((s, i) => s + i.cy, 0) / n, mx = kiri.reduce((s, i) => s + i.x, 0) / n;
            let atas = 0, bawah = 0;
            kiri.forEach((i) => { atas += (i.cy - my) * (i.x - mx); bawah += (i.cy - my) ** 2; });
            m = bawah ? atas / bawah : 0;
            if (Math.abs(m) > 0.3) m = 0;
        }
        if (m) {
            const x0 = Math.min(...items.map((i) => i.x));
            items = items.map((i) => ({ ...i, cy: i.cy + m * (i.cx - x0), y: i.y + m * (i.cx - x0) }));
        }
        keluaran.miring = Math.round(Math.atan(m) * 1800 / Math.PI) / 10;

        // --- Header: PROVINSI ... / KABUPATEN ... (KOTA ...).
        let provinsi = '', kabupaten = '';
        for (const it of items) {
            const t = rapat(it.text);
            if (!provinsi && /^PRO[VP]INSI\b/i.test(t)) provinsi = t.replace(/^PRO[VP]INSI\s*/i, '');
            else if (!kabupaten && /^KABUPATEN\b/i.test(t)) kabupaten = t.replace(/^KABUPATEN\s*/i, '');
            else if (!kabupaten && /^KOTA\s+\S/i.test(t) && it.cy < (kiri[0] ? kiri[0].cy : Infinity)) kabupaten = t;
        }

        // --- Area foto & tempat/tanggal terbit di kanan: diabaikan.
        const xLabel = kiri.length ? Math.min(...kiri.map((i) => i.x)) : Math.min(...items.map((i) => i.x));
        const xKanan = Math.max(...items.map((i) => i.x + i.w));
        const terbit = items.filter((i) => /^\s*[0-9OIL]{2}[-.\/][0-9OIL]{2}[-.\/][0-9OIL]{4}\s*$/i.test(i.text) && i.x > xLabel + (xKanan - xLabel) * 0.55);
        const batasKanan = terbit.length ? Math.min(...terbit.map((i) => i.x)) - tinggi * 2 : Infinity;

        // --- Label & isian.
        const label = [];
        const isian = {};
        for (const it of items) {
            const k = kenali(it);
            if (!k || label.some((l) => l.kunci === k)) continue;
            label.push({ kunci: k, it });
            const bagian = it.text.split(':');
            isian[k] = bagian.length > 1 ? [{ x: it.x + it.w * 0.5, text: bagian.slice(1).join(':') }] : [];
        }
        const sisa = items.filter((it) => !label.some((l) => l.it === it) && it.x < batasKanan && it.cy > (kiri.length ? Math.min(...kiri.map((i) => i.cy)) - tinggi * 1.5 : -Infinity)
            && !/^PRO[VP]INSI|^KABUPATEN/i.test(it.text));
        let induk = null;
        for (const it of sisa.sort((a, b) => a.cy - b.cy)) {
            // Label di kiri isian, pada baris yang sama; bila dua label sebaris (Jenis Kelamin & Gol. Darah) ambil yang paling kanan.
            const calon = label.filter((l) => l.it.x < it.x && Math.abs(l.it.cy - it.cy) < tinggi * 0.8);
            if (calon.length) {
                const dekat = Math.min(...calon.map((l) => Math.abs(l.it.cy - it.cy)));
                const sebaris = calon.filter((l) => Math.abs(l.it.cy - it.cy) <= dekat + tinggi * 0.35).sort((a, b) => b.it.x - a.it.x)[0];
                isian[sebaris.kunci].push({ x: it.x, text: it.text });
                induk = sebaris.kunci;
            } else if (induk && ['alamat', 'nama', 'pekerjaan'].includes(induk)) {
                // Baris lanjutan (alamat/nama panjang) tanpa label.
                isian[induk].push({ x: it.x + 100000 * it.cy, text: it.text });
            }
        }
        const nilai = {};
        for (const [k, bag] of Object.entries(isian)) {
            nilai[k] = rapat(bag.sort((a, b) => a.x - b.x).map((b) => b.text).join(' ').replace(/^\s*[:;]+\s*/, '').replace(/\s+[:;]\s*/g, ' ').replace(/^[:;]+$/, ''));
        }

        // --- NIK (cadangan: deretan 16 angka di bagian atas).
        let nik = angka(nilai.nik || '');
        if (nik.length < 15) {
            const c = items.find((i) => { const a = angka(i.text); return a.length >= 15 && a.length <= 17 && !POLA_TANGGAL.test(i.text); });
            if (c) nik = angka(c.text);
        }
        keluaran.nik = nik.substr(0, 16);
        const dariNik = uraiNik(keluaran.nik);

        keluaran.nama_lengkap = judulKapital(nilai.nama || '');
        const ttl = nilai.ttl || '';
        const cocokTgl = ttl.match(POLA_TANGGAL);
        if (cocokTgl) {
            keluaran.tanggal_lahir = tanggal(cocokTgl[0]);
            keluaran.tempat_lahir = judulKapital(ttl.slice(0, cocokTgl.index).replace(/[\s,.;:]+$/, ''));
        } else {
            keluaran.tempat_lahir = judulKapital(ttl.replace(/[\d\s,.;:\/-]+$/, ''));
        }
        if (!keluaran.tanggal_lahir && dariNik) { keluaran.tanggal_lahir = dariNik.tanggal_lahir; keluaran.dari_nik = true; }
        keluaran.jenis_kelamin = jk(nilai.jk) || (dariNik ? dariNik.jenis_kelamin : '');
        keluaran.golongan_darah = darah(nilai.darah);
        keluaran.agama = judulKapital(nilai.agama || '');
        keluaran.status_pernikahan = nikah(nilai.nikah);
        keluaran.pekerjaan_utama = judulKapital(nilai.pekerjaan || '');
        keluaran.kewarganegaraan = huruf(nilai.wn || '').replace(/[^A-Z]/g, '');

        const rtrw = nilai.rt_rw ? 'RT/RW ' + nilai.rt_rw.replace(/\s+/g, '') : '';
        keluaran.alamat = [nilai.alamat, rtrw, nilai.desa, nilai.kecamatan, kabupaten, provinsi]
            .filter(Boolean).map((t) => t === rtrw ? t : judulKapital(t)).join(', ')
            .replace(/\b(Jl|Jln|Gg|No|Kp)\.(?=\S)/g, '$1. ');

        // --- Catatan untuk petugas.
        if (!keluaran.nik) keluaran.catatan.push('NIK tidak terbaca; ketik dari kartu.');
        else if (keluaran.nik.length !== 16) keluaran.catatan.push(`NIK terbaca ${keluaran.nik.length} angka; mohon periksa.`);
        else if (!dariNik) keluaran.catatan.push('Tanggal di dalam NIK tidak sah; mohon periksa NIK.');
        else {
            if (cocokTgl && keluaran.tanggal_lahir && keluaran.tanggal_lahir.slice(2) !== dariNik.tanggal_lahir.slice(2)) keluaran.catatan.push('Tanggal lahir tidak cocok dengan NIK; salah satu salah baca.');
            if (jk(nilai.jk) && jk(nilai.jk) !== dariNik.jenis_kelamin) keluaran.catatan.push('Jenis kelamin tidak cocok dengan NIK.');
        }
        if (!keluaran.nama_lengkap) keluaran.catatan.push('Nama tidak terbaca; ketik dari kartu.');
        return keluaran;
    }

    // ---------- Pembacaan kedua ----------
    const POLA_CATATAN_NIK = /tidak cocok dengan NIK|^NIK .* terbaca|jenis kelamin tidak cocok/;
    const tglIndo = (t) => t.split('-').reverse().join('-');
    /** Catatan pemeriksaan NIK terhadap tanggal lahir & jenis kelamin di kolom KK. */
    function catatanNik(anggota) {
        const hasil = [];
        anggota.forEach((a) => {
            const isi = uraiNik(a.nik);
            if (a.nik && a.nik.length !== 16) hasil.push(`NIK ${a.nama_lengkap || '(tanpa nama)'} terbaca ${a.nik.length} angka; mohon periksa.`);
            else if (isi && a.tanggal_lahir && isi.tanggal_lahir !== a.tanggal_lahir) hasil.push(`${a.nama_lengkap || 'Anggota'}: tanggal lahir ${tglIndo(a.tanggal_lahir)} tidak cocok dengan NIK (${tglIndo(isi.tanggal_lahir)}); periksa mana yang salah baca.`);
            else if (isi && a.jenis_kelamin && isi.jenis_kelamin !== a.jenis_kelamin) hasil.push(`${a.nama_lengkap || 'Anggota'}: jenis kelamin tidak cocok dengan NIK.`);
            if (a._alt && hasil.length) hasil[hasil.length - 1] += ` Pembacaan kedua: ${a._alt}.`;
        });
        return hasil;
    }
    const nikKonsisten = (a) => { const i = uraiNik(a.nik); return !!i && (!a.tanggal_lahir || i.tanggal_lahir === a.tanggal_lahir) && (!a.jenis_kelamin || i.jenis_kelamin === a.jenis_kelamin); };
    /** Perlu dibaca sekali lagi (skala lain)? Tabel tidak terbaca atau ada NIK yang janggal. */
    function perluBacaUlang(h) { return !h.anggota.length || h.anggota.some((a) => !nikKonsisten(a)); }
    /**
     * Gabungkan dua pembacaan foto yang sama: untuk anggota yang NIK-nya janggal di pembacaan pertama,
     * pakai NIK & tanggal lahir dari pembacaan kedua bila di sana saling cocok; kolom kosong dilengkapi.
     */
    function gabungkanHasil(a, b) {
        if (!b || !b.anggota.length) return a;
        if (!a.anggota.length || b.anggota.length > a.anggota.length) return b;
        if (b.anggota.length !== a.anggota.length) return a;
        const h = JSON.parse(JSON.stringify(a));
        h.anggota.forEach((m, i) => {
            const n = b.anggota[i];
            if (mirip(m.nama_lengkap, n.nama_lengkap) < 0.6) return;
            // Dua pembacaan bisa sama-sama keliru tapi "cocok": angka yang sah tidak diganti, hanya yang cacat/kosong.
            if (!nikKonsisten(m)) {
                if (m.nik.length !== 16 && n.nik.length === 16) m.nik = n.nik;
                if (!m.tanggal_lahir && n.tanggal_lahir) m.tanggal_lahir = n.tanggal_lahir;
                const alt = [];
                if (n.nik && n.nik !== m.nik) alt.push('NIK ' + n.nik);
                if (n.tanggal_lahir && n.tanggal_lahir !== m.tanggal_lahir) alt.push('tanggal lahir ' + tglIndo(n.tanggal_lahir));
                if (alt.length) m._alt = alt.join(', ');
            }
            for (const [k, v] of Object.entries(n)) if (!m[k] && v) m[k] = v;
        });
        for (const k of ['nomor_kk', 'nama_kepala', 'alamat']) if ((!h[k] || (k === 'nomor_kk' && h[k].length !== 16)) && b[k]) h[k] = b[k];
        h.catatan = h.catatan.filter((c) => !POLA_CATATAN_NIK.test(c)).concat(catatanNik(h.anggota));
        h.anggota.forEach((m) => delete m._alt);
        return h;
    }

    // ---------- PDF (hasil scanner atau PDF digital) ----------
    // pdf.js (Apache-2.0) dimuat dari CDN hanya saat ada PDF; berkas tetap diproses di perangkat ini.
    const PDFJS = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@6.5.438/legacy/build/';
    let pdfjsJanji = null;
    function muatPdfjs() {
        if (!pdfjsJanji) {
            pdfjsJanji = import(PDFJS + 'pdf.min.mjs').then((m) => { m.GlobalWorkerOptions.workerSrc = PDFJS + 'pdf.worker.min.mjs'; return m; })
                .catch((e) => { pdfjsJanji = null; throw e; });
        }
        return pdfjsJanji;
    }
    async function bukaPdf(berkas) {
        const pdfjs = await muatPdfjs();
        const dok = await pdfjs.getDocument({ data: new Uint8Array(await berkas.arrayBuffer()) }).promise;
        return { dok, jumlah: dok.numPages };
    }
    /** Potongan teks PDF yang bersambung (per huruf/kata) digabung menjadi satu kotak per sel, seperti hasil OCR. */
    function gabungPotongan(kotak) {
        const urut = [...kotak].sort((a, b) => (a.box.y + a.box.height / 2) - (b.box.y + b.box.height / 2) || a.box.x - b.box.x);
        const hasil = [];
        for (const k of urut) {
            const cy = k.box.y + k.box.height / 2;
            const akhir = hasil.find((h) => Math.abs((h.box.y + h.box.height / 2) - cy) < k.box.height * 0.35
                && k.box.x - (h.box.x + h.box.width) < k.box.height * 0.6 && k.box.x - (h.box.x + h.box.width) > -k.box.height * 0.5);
            if (akhir) {
                const celah = k.box.x - (akhir.box.x + akhir.box.width);
                akhir.text += (celah > k.box.height * 0.15 && !/\s$/.test(akhir.text) ? ' ' : '') + k.text;
                const kanan = Math.max(akhir.box.x + akhir.box.width, k.box.x + k.box.width);
                akhir.box.y = Math.min(akhir.box.y, k.box.y);
                akhir.box.height = Math.max(akhir.box.height, k.box.height);
                akhir.box.width = kanan - akhir.box.x;
            } else {
                hasil.push({ text: k.text, box: { ...k.box } });
            }
        }
        return hasil.map((h) => ({ ...h, text: rapat(h.text) })).filter((h) => h.text);
    }
    /**
     * Render satu halaman PDF ke kanvas (sisi terpanjang ±panjang px).
     * teks = kotak teks bila PDF digital (dibaca langsung, tanpa OCR); null bila PDF hasil scan (perlu OCR).
     */
    async function halamanPdf(dok, nomor, panjang) {
        const pdfjs = await muatPdfjs();
        const hal = await dok.getPage(nomor);
        const dasar = hal.getViewport({ scale: 1 });
        const skala = (panjang || 3000) / Math.max(dasar.width, dasar.height);
        const vp = hal.getViewport({ scale: skala });
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.round(vp.width); kanvas.height = Math.round(vp.height);
        const ctx = kanvas.getContext('2d');
        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, kanvas.width, kanvas.height);
        await hal.render({ canvas: kanvas, canvasContext: ctx, viewport: vp }).promise;
        const kotak = [];
        for (const it of (await hal.getTextContent()).items) {
            if (!it.str || !it.str.trim()) continue;
            const t = pdfjs.Util.transform(vp.transform, it.transform);
            const tinggi = Math.hypot(t[2], t[3]) || 10;
            kotak.push({ text: it.str, box: { x: t[4], y: t[5] - tinggi, width: Math.max(1, it.width * skala), height: tinggi } });
        }
        const teks = gabungPotongan(kotak);
        const layak = teks.length >= 8 && teks.some((k) => angka(k.text).length >= 15);
        return { kanvas, teks: layak ? teks : null };
    }

    /** Nilai kelengkapan hasil baca KTP (untuk memilih pembacaan terbaik). */
    function skorKtp(d) {
        if (!d) return 0;
        const isi = ['nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat', 'status_pernikahan', 'pekerjaan_utama'].filter((k) => d[k]).length;
        return isi + (d.nik && d.nik.length === 16 && uraiNik(d.nik) ? 3 : 0);
    }
    /**
     * Area KTP di halaman scan (mis. KTP kecil di kertas A4): dipotong dan diperbesar untuk dibaca ulang.
     * Kartu diperkirakan dari kolom label (NIK, Nama, ... Berlaku Hingga) dengan rasio kartu 85,6 × 54 mm.
     * Mengembalikan kanvas baru, atau null bila KTP sudah memenuhi gambar.
     */
    function areaKtp(hasilOcr, kanvas) {
        const items = siapkan(hasilOcr);
        if (!items.length || !kanvas) return null;
        const W = kanvas.width, H = kanvas.height;
        const label = items.filter((i) => { const h = huruf(i.text.split(':')[0]); return LABEL_TKP_SEMUA.some((p) => p.test(h)) || labelKabur(h, LABEL_KTP_KATA); });
        let x0, y0, x1, y1;
        if (label.length >= 3) {
            const tinggiKartu = (Math.max(...label.map((i) => i.y + i.h)) - Math.min(...label.map((i) => i.y))) * 1.45;
            const lebarKartu = tinggiKartu * 1.585;
            x0 = Math.min(...label.map((i) => i.x)) - lebarKartu * 0.06;
            y0 = Math.min(...label.map((i) => i.y)) - tinggiKartu * 0.3;
            x1 = x0 + lebarKartu * 1.08; y1 = y0 + tinggiKartu * 1.15;
        } else {
            x0 = Math.min(...items.map((i) => i.x)); y0 = Math.min(...items.map((i) => i.y));
            x1 = Math.max(...items.map((i) => i.x + i.w)); y1 = Math.max(...items.map((i) => i.y + i.h));
            const m = (y1 - y0) * 0.1; x0 -= m; y0 -= m; x1 += m; y1 += m;
        }
        x0 = Math.max(0, x0); y0 = Math.max(0, y0); x1 = Math.min(W, x1); y1 = Math.min(H, y1);
        const w = x1 - x0, h = y1 - y0;
        if (w < 50 || h < 30 || (w * h) / (W * H) > 0.45) return null;
        const skala = Math.min(3, 2000 / Math.max(w, h));
        const c = (typeof document !== 'undefined') ? document.createElement('canvas') : null;
        if (!c) return { x0, y0, w, h, skala };
        c.width = Math.round(w * skala); c.height = Math.round(h * skala);
        const ctx = c.getContext('2d');
        ctx.imageSmoothingQuality = 'high';
        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
        ctx.drawImage(kanvas, x0, y0, w, h, 0, 0, c.width, c.height);
        return c;
    }
    const LABEL_TKP_SEMUA = LABEL_KTP.map(([, p]) => p);

    const api = { urai, uraiKtp, uraiNik, angka, tanggal, perluBacaUlang, gabungkanHasil, bukaPdf, halamanPdf, gabungPotongan, areaKtp, skorKtp };
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    else global.PindaiKK = api;
})(typeof window !== 'undefined' ? window : globalThis);
