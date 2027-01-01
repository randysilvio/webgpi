{{--
  Pilihan sektor → unit yang dipakai layar pindai KK dan KTP (variabel: $sektorPeta, $jemaat).
  Nilai khusus: '-' belum ditentukan, '+' ketik nama sendiri. Pilihan terakhir diingat per jemaat di perangkat ini.
--}}
<script>
    window.PETA_SEKTOR = @js($sektorPeta);
    window.pilihSektor = (awal) => {
        const peta = window.PETA_SEKTOR, kunci = 'pindai-sektor-' + @js($jemaat?->id);
        const unitDari = (sektor) => (peta.find((s) => s.nama === sektor) || { unit: [] }).unit;
        let ingatan = null;
        try { ingatan = JSON.parse(localStorage.getItem(kunci)); } catch (e) { /* penyimpanan ditutup */ }
        const urai = (s) => {
            const r = { sektorPilih: '', sektorKetik: '', unitPilih: '', unitKetik: '' };
            if (!s || !s.sektor) return r;
            if (peta.some((p) => p.nama === s.sektor)) r.sektorPilih = s.sektor; else { r.sektorPilih = '+'; r.sektorKetik = s.sektor; }
            if (s.unit) { if (unitDari(s.sektor).includes(s.unit)) r.unitPilih = s.unit; else { r.unitPilih = '+'; r.unitKetik = s.unit; } }
            return r;
        };
        return {
            peta, unitDari,
            ...urai(awal && awal.sektor ? awal : ingatan),
            aturSektor(s) { Object.assign(this, urai(s)); },
            nilaiSektor() { return this.sektorPilih === '+' || !peta.length ? this.sektorKetik.trim() : (this.sektorPilih === '-' ? '' : this.sektorPilih); },
            nilaiUnit() { return this.unitPilih === '+' || !unitDari(this.sektorPilih).length ? this.unitKetik.trim() : this.unitPilih; },
            /** Pemindaian dibuka setelah sektor dipilih (jemaat yang belum punya sektor tidak dihalangi). */
            sektorSiap() { return !peta.length || (this.sektorPilih !== '' && (this.sektorPilih !== '+' || this.sektorKetik.trim() !== '')); },
            ingatSektor() {
                try { localStorage.setItem(kunci, JSON.stringify({ sektor: this.nilaiSektor(), unit: this.nilaiUnit() })); } catch (e) { /* abaikan */ }
            },
        };
    };
</script>
