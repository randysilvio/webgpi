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
            .replace(/[OQD]/g, '0').replace(/[IL|!]/g, '1').replace(/Z/g, '2').replace(/S/g, '5').replace(/B/g, '8').replace(/G/g, '6')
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
        ['nama_kepala', /NAMAKEPALA/],
        ['alamat', /^ALAMAT/],
        ['rt_rw', /^RT\/?RW|^RT\/?R\.?W/],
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

    function urai(hasilOcr) {
        const { items, miring } = luruskan(siapkan(hasilOcr));
        const tinggi = median(items.map((i) => i.h));
        const keluaran = { nomor_kk: '', nama_kepala: '', alamat: '', anggota: [], catatan: [], miring: Math.round(Math.atan(miring) * 1800 / Math.PI) / 10 };
        if (!items.length) {
            keluaran.catatan.push('Tidak ada teks yang terbaca. Foto ulang dengan cahaya cukup dan kartu memenuhi layar.');
            return keluaran;
        }

        const judul1 = items.find((i) => /NAMALENGKAP/.test(huruf(i.text)));
        const judul2 = items.find((i) => /STATUSPERKAWINAN|HUBUNGANDALAM/.test(huruf(i.text)) && (!judul1 || i.cy > judul1.cy));
        const yJudul1 = judul1 ? judul1.cy : Infinity;

        // --- Nomor KK: deretan 16 angka di atas tabel (biasanya di bawah tulisan KARTU KELUARGA).
        const atas = items.filter((i) => i.cy < yJudul1).sort((a, b) => a.cy - b.cy);
        for (const it of atas) {
            const a = angka(it.text.replace(/^N[O0]\.?/i, ''));
            if (a.length >= 15 && a.length <= 17 && !/NAMA|ALAMAT/.test(huruf(it.text))) {
                keluaran.nomor_kk = a.substr(0, 16);
                break;
            }
        }

        // --- Data kepala (Nama Kepala Keluarga, Alamat, RT/RW, Desa, Kecamatan, ...).
        const label = [];
        for (const it of atas) {
            const h = huruf(it.text.split(':')[0]);
            const cocok = LABEL_KEPALA.find(([, p]) => p.test(h));
            if (cocok) label.push({ kunci: cocok[0], it });
        }
        // Setiap kotak isian dipasangkan dengan label di kolom kirinya yang paling dekat barisnya.
        const kepala = {};
        const kelompokX = [];
        for (const l of label) {
            const g = kelompokX.find((k) => Math.abs(k.x - l.it.x) < tinggi * 4);
            if (g) g.label.push(l); else kelompokX.push({ x: l.it.x, label: [l] });
        }
        const isian = {};
        label.forEach(({ kunci, it }) => {
            isian[kunci] = it.text.includes(':') ? [{ x: it.x + it.w, text: it.text.split(':').slice(1).join(':') }] : [];
        });
        for (const it of atas) {
            if (label.some((l) => l.it === it) || angka(it.text).length >= 15 || /KARTUKELUARGA/.test(huruf(it.text))) continue;
            const kiri = kelompokX.filter((k) => k.x < it.x).sort((a, b) => b.x - a.x)[0];
            if (!kiri) continue;
            let dekat = null;
            let jarak = Infinity;
            for (const l of kiri.label) {
                const d = Math.abs(l.it.cy - it.cy);
                if (d < jarak) { jarak = d; dekat = l; }
            }
            if (dekat && jarak < tinggi * 0.8) isian[dekat.kunci].push({ x: it.x, text: it.text });
        }
        for (const [kunci, bagian] of Object.entries(isian)) {
            kepala[kunci] = rapat(bagian.sort((a, b) => a.x - b.x).map((b) => b.text).join(' ').replace(/^\s*[:;]\s*/, '').replace(/\s+:\s*/g, ' '));
        }
        keluaran.nama_kepala = judulKapital(kepala.nama_kepala || '');
        const rtrw = kepala.rt_rw ? 'RT/RW ' + kepala.rt_rw : '';
        keluaran.alamat = [kepala.alamat, rtrw, kepala.desa, kepala.kecamatan, kepala.kabupaten, kepala.provinsi]
            .filter(Boolean).map((t) => t === rtrw ? t : judulKapital(t)).join(', ');

        // --- Tabel 1: satu baris per NIK.
        const yAkhir1 = judul2 ? judul2.cy - tinggi : Infinity;
        const jangkar1 = judul1 ? jangkar(items, KOLOM_1, judul1.cy, tinggi) : {};
        // Kotak NIK: sebagian besar angka, 12-18 digit (NIK yang salah baca tetap jadi baris, ditandai untuk diperiksa).
        const miripNik = (t) => { const a = angka(t); const bersih = t.replace(/[\s.\-]/g, ''); return a.length >= 12 && a.length <= 18 && a.length >= bersih.length * 0.8; };
        const kandidatNik = items.filter((i) => i.cy > yJudul1 && i.cy < yAkhir1 && miripNik(i.text) && !/\d{2}[-\/]\d{2}[-\/]\d{4}/.test(i.text));
        const barisNik = baris(kandidatNik, tinggi * 0.6);
        const anggota = [];
        for (const b of barisNik) {
            const isiBaris = items.filter((i) => Math.abs(i.cy - b.cy) < tinggi * 0.7 && i.cy < yAkhir1);
            let peta;
            if (Object.keys(jangkar1).length >= 4) {
                peta = petakan(isiBaris, jangkar1);
            } else {
                // Judul kolom tidak terbaca: urutan kiri ke kanan sesuai format KK.
                const urut = isiBaris.sort((a, c) => a.x - c.x).map((i) => i.text);
                const iNik = urut.findIndex((t) => miripNik(t));
                const kiri = urut.slice(0, iNik).filter((t) => !/^\d{1,2}$/.test(t));
                const kanan = urut.slice(iNik + 1);
                peta = { nama_lengkap: kiri.join(' '), nik: urut[iNik], jenis_kelamin: kanan[0], tempat_lahir: kanan[1], tanggal_lahir: kanan[2],
                    agama: kanan[3], pendidikan_terakhir: kanan[4], pekerjaan_utama: kanan[5], golongan_darah: kanan[6] };
            }
            const nik = angka(peta.nik || b.items[0].text).substr(0, 16);
            const dariNik = uraiNik(nik);
            const tgl = tanggal(peta.tanggal_lahir);
            anggota.push({
                nama_lengkap: judulKapital((peta.nama_lengkap || '').replace(/^\d{1,2}\s+/, '')),
                nik,
                jenis_kelamin: jk(peta.jenis_kelamin) || (dariNik ? dariNik.jenis_kelamin : ''),
                tempat_lahir: judulKapital(peta.tempat_lahir || ''),
                tanggal_lahir: tgl || (dariNik ? dariNik.tanggal_lahir : ''),
                agama: rapat(peta.agama || ''),
                pendidikan_terakhir: pendidikan(peta.pendidikan_terakhir),
                pekerjaan_utama: judulKapital(peta.pekerjaan_utama || ''),
                golongan_darah: darah(peta.golongan_darah),
                status_pernikahan: '', status_dalam_keluarga: '', nama_ayah: '', nama_ibu: '',
                dari_nik: !tgl && !!dariNik,
            });
        }

        // --- Tabel 2: status perkawinan, hubungan, nama orang tua; baris ke-n = anggota ke-n.
        if (judul2 && anggota.length) {
            const jangkar2 = jangkar(items, KOLOM_2, judul2.cy, tinggi);
            const bawah = items.filter((i) => i.cy > judul2.cy + tinggi * 0.8 && !/DIKELUARKAN|KEPALADINAS|TANDATANGAN/.test(huruf(i.text)));
            const kataJudul = /AYAH$|^IBU$|PASPOR|KITAP|KITAS|DOKUMEN|ORANGTUA|^\(\d+\)$/;
            const barisData = baris(bawah, tinggi * 0.6)
                .filter((b) => b.items.length >= 2 && !b.items.every((i) => kataJudul.test(huruf(i.text))))
                .filter((b) => b.items.some((i) => /KAWIN|CERAI|KEPALA|ISTRI|ISTERI|ANAK|WNI|WNA|FAMILI|CUCU|MENANTU|ORANGTUA|MERTUA/.test(huruf(i.text))));
            barisData.slice(0, anggota.length).forEach((b, n) => {
                const peta = Object.keys(jangkar2).length >= 3 ? petakan(b.items, jangkar2) : {};
                const semua = b.items.map((i) => i.text).join(' ');
                const a = anggota[n];
                a.status_pernikahan = nikah(peta.status_pernikahan || semua);
                a.status_dalam_keluarga = hubungan(peta.status_dalam_keluarga || (semua.match(/KEPALA\s*KELUARGA|ISTERI|ISTRI|ANAK|FAMILI\s*LAIN|CUCU|MENANTU|ORANG\s*TUA|MERTUA/i) || [''])[0]);
                a.nama_ayah = peta.nama_ayah && peta.nama_ayah !== '-' ? judulKapital(peta.nama_ayah) : '';
                a.nama_ibu = peta.nama_ibu && peta.nama_ibu !== '-' ? judulKapital(peta.nama_ibu) : '';
            });
        }

        if (!anggota.length) {
            keluaran.catatan.push('Baris anggota keluarga (NIK) tidak terbaca. Pastikan seluruh tabel terlihat jelas dan tidak miring.');
        }
        anggota.forEach((a) => {
            if (a.nik.length !== 16) keluaran.catatan.push(`NIK ${a.nama_lengkap || '(tanpa nama)'} terbaca ${a.nik.length} angka; mohon periksa.`);
        });
        if (keluaran.nomor_kk && keluaran.nomor_kk.length !== 16) keluaran.catatan.push('No. KK tidak lengkap terbaca; mohon periksa.');
        keluaran.anggota = anggota;
        return keluaran;
    }

    const api = { urai, uraiNik, angka, tanggal };
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    else global.PindaiKK = api;
})(typeof window !== 'undefined' ? window : globalThis);
