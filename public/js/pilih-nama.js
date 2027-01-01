// Kotak cari nama pada formulir Struktur Organisasi (pendeta/pegawai dan warga).
document.addEventListener('alpine:init', () => {
    Alpine.data('pilihNama', ({ url, id, label }) => ({
        id, kata: label || '', hasil: [], buka: false, sorot: 0, saring: '', pesan: '', urut: 0, jeda: null,

        // Nama yang diketik tetapi belum dipilih tidak boleh tersimpan sebagai jabatan kosong.
        periksa(aktif) {
            this.$refs.kotak.setCustomValidity(aktif && this.kata.trim() && !this.id ? 'Pilih nama dari daftar hasil, atau kosongkan.' : '');
        },
        muat(tunggu) {
            clearTimeout(this.jeda);
            this.jeda = setTimeout(() => this.ambil(), tunggu);
        },
        async ambil() {
            const ke = ++this.urut;
            this.buka = true;
            if (!this.hasil.length) this.pesan = 'Mencari…';
            let d = null;
            try {
                // Kotak yang sudah berisi pilihan menampilkan daftar awal, bukan hanya orang itu.
                const q = this.id ? '' : this.kata.trim();
                const r = await fetch(url + (url.includes('?') ? '&' : '?') + new URLSearchParams({ q, saring: this.saring }), { headers: { Accept: 'application/json' } });
                if (r.ok) d = await r.json();
            } catch (e) { /* ditangani di bawah */ }
            if (ke !== this.urut) return; // jawaban lama
            this.hasil = d ? d.hasil : [];
            this.pesan = d ? d.pesan : 'Daftar tidak dapat dimuat. Periksa sambungan internet lalu coba lagi.';
            this.sorot = 0;
            this.$nextTick(() => { this.$refs.daftar.scrollTop = 0; });
        },
        geser(n) {
            if (!this.buka) return this.muat(0);
            if (!this.hasil.length) return;
            this.sorot = (this.sorot + n + this.hasil.length) % this.hasil.length;
            this.$refs.daftar.querySelectorAll('button')[this.sorot]?.scrollIntoView({ block: 'nearest' });
        },
        enter(e) {
            if (!this.buka) return;
            e.preventDefault();
            if (this.hasil[this.sorot]) this.pilih(this.hasil[this.sorot]);
        },
        pilih(o) {
            this.urut++;
            clearTimeout(this.jeda);
            this.id = o.id;
            this.kata = o.teks;
            this.buka = false;
        },
        kosongkan() {
            this.id = null;
            this.kata = '';
            this.hasil = [];
            this.$refs.kotak.focus();
            this.muat(0);
        },
    }));
});
