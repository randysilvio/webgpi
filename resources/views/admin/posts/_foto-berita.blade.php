{{--
    Editor foto berita: foto (kamera/galeri) → template landscape 16:9 → menjadi lampiran "image" berita.
    Permanen: logo gereja kanan atas, susunan gradasi bawah, alamat situs. Bisa diatur: tagline kiri atas (teks/logo) dan warna gradasi.
    Pengaturan diingat di peramban (localStorage), jadi berita berikutnya tinggal pilih foto dan ketik keterangan.
--}}
@php
    $logoGereja = \App\Support\Kop::logo();
    $hostSitus = request()->getHost();
    $domainSitus = (filter_var($hostSitus, FILTER_VALIDATE_IP) || $hostSitus === 'localhost') ? 'gpipapua.org' : preg_replace('/^www\./', '', $hostSitus);
@endphp

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;800&display=swap" rel="stylesheet">
@endpush

<div x-data="fotoBerita(@js($logoGereja), @js($domainSitus), @js($fotoAwal ?? null))" x-init="mulai()" class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus md:col-span-2">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2 mb-4">
        <label class="label mb-0">Foto berita</label>
        <span class="hint" x-show="foto" x-cloak>Geser foto untuk mengatur posisi.</span>
    </div>

    {{-- Berkas yang benar-benar dikirim ke server; diisi otomatis dari hasil editor. --}}
    <input type="file" name="image" accept="image/*" x-ref="berkas" class="hidden">
    <input type="file" accept="image/*" capture="environment" x-ref="kamera" class="hidden" @change="pilih($event)">
    <input type="file" accept="image/*" x-ref="galeri" class="hidden" @change="pilih($event)">

    <div class="flex flex-wrap gap-2">
        <button type="button" class="btn-primary btn-sm" @click="$refs.kamera.click()"><i data-lucide="camera" class="w-4 h-4"></i> Ambil foto</button>
        <button type="button" class="btn-light btn-sm" @click="$refs.galeri.click()"><i data-lucide="image" class="w-4 h-4"></i> Pilih dari galeri</button>
        <button type="button" class="btn-ghost btn-sm text-red-600" x-show="foto" x-cloak @click="buang()"><i data-lucide="x" class="w-4 h-4"></i> Batal pakai foto ini</button>
    </div>
    @error('image') <p class="field-error mt-2">{{ $message }}</p> @enderror

    <div x-show="foto" x-cloak class="mt-4 grid grid-cols-1 lg:grid-cols-5 gap-5">
        <div class="lg:col-span-3 space-y-2">
            <canvas x-ref="kanvas" width="1600" height="900"
                    class="w-full rounded-xl border border-slate-200 bg-slate-100 touch-none cursor-grab active:cursor-grabbing"
                    @pointerdown="seretMulai($event)" @pointermove="seret($event)" @pointerup="seretSelesai($event)" @pointercancel="seretSelesai($event)"></canvas>
            <div class="flex items-center gap-3">
                <i data-lucide="zoom-in" class="w-4 h-4 text-slate-400"></i>
                <input type="range" min="1" max="3" step="0.01" x-model.number="zoom" @input="gambar()" class="flex-1 accent-brand-800" aria-label="Perbesar foto">
            </div>
        </div>

        <div class="lg:col-span-2 space-y-4">
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
                <input type="checkbox" x-model="templat" @change="simpanSetelan(); gambar()" class="rounded border-slate-300 text-brand-800">
                Pakai template foto berita
            </label>

            <template x-if="templat">
                <div class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="label">Keterangan utama <span class="text-slate-400 font-normal">(boleh kosong)</span></label>
                            <button type="button" class="text-xs font-semibold text-brand-700" @click="salinJudul()">Salin judul</button>
                        </div>
                        <textarea x-model="keterangan" @input="ikutJudul = false; gambar()" rows="2" class="input w-full" placeholder="mis. Ibadah Syukur HUT Jemaat ke-50"></textarea>
                    </div>
                    <div>
                        <label class="label">Label kecil di atas keterangan <span class="text-slate-400 font-normal">(boleh kosong)</span></label>
                        <input type="text" x-model="label" @input="gambar(); simpanSetelan()" class="input w-full" placeholder="mis. Dokumentasi">
                    </div>

                    <div>
                        <label class="label">Tagline kiri atas</label>
                        <div class="inline-flex rounded-lg border border-slate-200 p-0.5 text-xs font-semibold mb-2">
                            <button type="button" class="px-3 py-1.5 rounded-md" :class="jenisTagline === 'teks' ? 'bg-brand-800 text-white' : 'text-slate-600'" @click="jenisTagline = 'teks'; simpanSetelan(); gambar()">Tulisan</button>
                            <button type="button" class="px-3 py-1.5 rounded-md" :class="jenisTagline === 'logo' ? 'bg-brand-800 text-white' : 'text-slate-600'" @click="jenisTagline = 'logo'; simpanSetelan(); gambar()">Logo</button>
                        </div>
                        <div x-show="jenisTagline === 'teks'">
                            <textarea x-model="tagline" @input="gambar(); simpanSetelan()" rows="2" class="input w-full" placeholder="mis. SINODE&#10;GPI PAPUA"></textarea>
                            <p class="hint">Enter untuk pindah baris. Kosongkan bila tidak perlu.</p>
                        </div>
                        <div x-show="jenisTagline === 'logo'" class="flex items-center gap-3">
                            <img :src="logoTagline" x-show="logoTagline" class="h-12 max-w-[8rem] object-contain rounded border border-slate-200 bg-slate-50 p-1">
                            <input type="file" accept="image/*" x-ref="logoKiri" class="hidden" @change="pilihLogo($event)">
                            <button type="button" class="btn-light btn-sm" @click="$refs.logoKiri.click()" x-text="logoTagline ? 'Ganti logo' : 'Unggah logo'"></button>
                            <button type="button" class="btn-ghost btn-sm text-red-600" x-show="logoTagline" @click="logoTagline = null; gbrLogoKiri = null; simpanSetelan(); gambar()">Hapus</button>
                        </div>
                    </div>

                    <div>
                        <label class="label">Warna gradasi bawah</label>
                        <div class="flex items-center gap-2">
                            <template x-for="w in pilihanWarna" :key="w">
                                <button type="button" class="w-8 h-8 rounded-full border-2 transition" :style="'background:' + w"
                                        :class="warna.toLowerCase() === w ? 'border-brand-800 scale-110' : 'border-slate-200'"
                                        @click="warna = w; simpanSetelan(); gambar()" :aria-label="'Warna ' + w"></button>
                            </template>
                            <input type="color" x-model="warna" @input="gambar()" @change="simpanSetelan()" class="w-9 h-9 rounded cursor-pointer border border-slate-200 p-0.5" aria-label="Warna lain">
                        </div>
                    </div>
                </div>
            </template>

            <p class="hint" x-show="! templat">Foto dipakai apa adanya (diperkecil otomatis agar ringan diunggah).</p>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
function fotoBerita(logoGereja, domain, fotoAwal) {
    const W = 1600, H = 900, KUNCI = 'fotoBerita.v1';
    const FONT = '"Plus Jakarta Sans", system-ui, sans-serif';

    const muatGambar = (src) => new Promise((ok, gagal) => { const i = new Image(); i.onload = () => ok(i); i.onerror = gagal; i.src = src; });
    const bacaBerkas = (f) => new Promise((ok, gagal) => { const r = new FileReader(); r.onload = () => ok(r.result); r.onerror = gagal; r.readAsDataURL(f); });
    const keRgb = (hex) => { const h = hex.replace('#', ''); const n = parseInt(h.length === 3 ? h.split('').map(c => c + c).join('') : h, 16); return [(n >> 16) & 255, (n >> 8) & 255, n & 255]; };

    return {
        foto: null, gbrLogo: null, gbrLogoKiri: null,
        zoom: 1, ox: 0, oy: 0, tarik: null, kotor: false, ikutJudul: true,
        templat: true, keterangan: '', label: '', jenisTagline: 'teks', tagline: '', logoTagline: null, warna: '#ffffff',
        pilihanWarna: ['#ffffff', '#1b2f51', '#0f172a', '#7a1f2b', '#14532d', '#b8860b'],

        async mulai() {
            const form = this.$el.closest('form');
            form && form.addEventListener('submit', async (e) => {
                if (! this.foto || ! this.kotor) return;
                e.preventDefault();
                await this.ekspor();
                form.requestSubmit(e.submitter || undefined);
            });
            // Keterangan mengikuti judul berita sampai pengguna mengetik keterangan sendiri.
            const judul = document.querySelector('input[name="title"]');
            judul && judul.addEventListener('input', () => { if (this.ikutJudul) { this.keterangan = judul.value.trim(); this.gambar(); } });

            try { Object.assign(this, JSON.parse(localStorage.getItem(KUNCI) || '{}')); } catch (e) {}
            if (logoGereja) this.gbrLogo = await muatGambar(logoGereja).catch(() => null);
            if (this.logoTagline) this.gbrLogoKiri = await muatGambar(this.logoTagline).catch(() => null);
            document.fonts && Promise.all([document.fonts.load('800 60px ' + FONT), document.fonts.load('500 30px ' + FONT)]).then(() => this.gambar());
            // Foto yang dibagikan dari galeri/WhatsApp ke aplikasi langsung dimuat.
            if (fotoAwal) {
                this.foto = await muatGambar(fotoAwal).catch(() => null);
                if (this.foto) { this.salinJudul(true); this.$nextTick(() => this.gambar()); }
            }
        },

        simpanSetelan() {
            const { templat, label, jenisTagline, tagline, logoTagline, warna } = this;
            try { localStorage.setItem(KUNCI, JSON.stringify({ templat, label, jenisTagline, tagline, logoTagline, warna })); } catch (e) {}
        },

        async pilih(e) {
            const f = e.target.files[0];
            e.target.value = '';
            if (! f) return;
            this.foto = await muatGambar(await bacaBerkas(f)).catch(() => null);
            if (! this.foto) { alert('Berkas ini bukan gambar yang bisa dibaca.'); return; }
            this.zoom = 1; this.ox = 0; this.oy = 0;
            if (this.ikutJudul) this.salinJudul(true);
            this.$nextTick(() => this.gambar());
        },

        async pilihLogo(e) {
            const f = e.target.files[0];
            e.target.value = '';
            if (! f) return;
            const asli = await muatGambar(await bacaBerkas(f)).catch(() => null);
            if (! asli) return;
            // Diperkecil agar muat disimpan di peramban.
            const s = Math.min(1, 600 / Math.max(asli.width, asli.height));
            const c = document.createElement('canvas');
            c.width = Math.round(asli.width * s); c.height = Math.round(asli.height * s);
            c.getContext('2d').drawImage(asli, 0, 0, c.width, c.height);
            this.logoTagline = c.toDataURL('image/png');
            this.gbrLogoKiri = await muatGambar(this.logoTagline);
            this.simpanSetelan(); this.gambar();
        },

        salinJudul(diam = false) {
            const judul = document.querySelector('input[name="title"]')?.value?.trim();
            if (judul) { this.keterangan = judul; this.ikutJudul = true; this.gambar(); }
            else if (! diam) alert('Judul berita belum diisi.');
        },

        buang() {
            this.foto = null; this.kotor = false;
            this.$refs.berkas.value = '';
        },

        seretMulai(e) { if (! this.foto) return; this.tarik = { x: e.clientX, y: e.clientY, ox: this.ox, oy: this.oy }; e.target.setPointerCapture(e.pointerId); },
        seret(e) {
            if (! this.tarik) return;
            const skala = W / this.$refs.kanvas.clientWidth;
            this.ox = this.tarik.ox + (e.clientX - this.tarik.x) * skala;
            this.oy = this.tarik.oy + (e.clientY - this.tarik.y) * skala;
            this.gambar();
        },
        seretSelesai() { this.tarik = null; },

        /** Posisi foto menutupi seluruh bidang (cover) + zoom + geser, dijaga agar tidak ada bagian kosong. */
        tataFoto(lebar, tinggi) {
            const f = this.foto, s = Math.max(lebar / f.width, tinggi / f.height) * this.zoom;
            const dw = f.width * s, dh = f.height * s;
            const x = Math.min(0, Math.max(lebar - dw, (lebar - dw) / 2 + this.ox));
            const y = Math.min(0, Math.max(tinggi - dh, (tinggi - dh) / 2 + this.oy));
            this.ox = x - (lebar - dw) / 2; this.oy = y - (tinggi - dh) / 2;
            return [x, y, dw, dh];
        },

        gambar() {
            const kv = this.$refs.kanvas;
            if (! kv || ! this.foto) return;
            this.kotor = true;
            const c = kv.getContext('2d');
            c.clearRect(0, 0, W, H);
            c.drawImage(this.foto, ...this.tataFoto(W, H));
            if (this.templat) this.hias(c);
        },

        hias(c) {
            const [r, g, b] = keRgb(this.warna || '#ffffff');
            const terang = (0.299 * r + 0.587 * g + 0.114 * b) > 160;
            const warnaTeks = terang ? '#0f172a' : '#ffffff';

            // Gradasi bawah (permanen; hanya warnanya yang bisa diganti).
            const gr = c.createLinearGradient(0, H * 0.4, 0, H);
            gr.addColorStop(0, `rgba(${r},${g},${b},0)`);
            gr.addColorStop(0.45, `rgba(${r},${g},${b},0.6)`);
            gr.addColorStop(0.75, `rgba(${r},${g},${b},0.93)`);
            gr.addColorStop(1, `rgba(${r},${g},${b},1)`);
            c.fillStyle = gr; c.fillRect(0, H * 0.4, W, H * 0.6);

            const bayangan = (aktif) => { c.shadowColor = aktif ? 'rgba(0,0,0,.4)' : 'transparent'; c.shadowBlur = aktif ? 14 : 0; c.shadowOffsetY = aktif ? 3 : 0; };

            // Logo gereja kanan atas (permanen).
            if (this.gbrLogo) {
                const t = 132, l = this.gbrLogo.width * t / this.gbrLogo.height;
                bayangan(true); c.drawImage(this.gbrLogo, W - 52 - l, 44, l, t); bayangan(false);
            }

            // Tagline kiri atas: tulisan bergaris tepi atau logo unggahan.
            if (this.jenisTagline === 'logo' && this.gbrLogoKiri) {
                const i = this.gbrLogoKiri; let t = 120, l = i.width * t / i.height;
                if (l > 480) { l = 480; t = i.height * l / i.width; }
                bayangan(true); c.drawImage(i, 52, 44, l, t); bayangan(false);
            } else if (this.jenisTagline === 'teks' && this.tagline.trim()) {
                const baris = this.tagline.split('\n').map(s => s.trim()).filter(Boolean).slice(0, 3);
                c.font = `800 54px ${FONT}`; c.textAlign = 'left'; c.textBaseline = 'top';
                c.lineJoin = 'round'; c.lineWidth = 8; c.strokeStyle = '#111827'; c.fillStyle = '#ffffff';
                baris.forEach((s, n) => { c.strokeText(s, 52, 48 + n * 54); c.fillText(s, 52, 48 + n * 54); });
            }

            // Alamat situs kanan bawah (permanen).
            c.textBaseline = 'alphabetic'; c.textAlign = 'right'; c.fillStyle = warnaTeks; c.globalAlpha = 0.8;
            c.font = `500 26px ${FONT}`; this.spasi(c, '4px');
            c.fillText(domain, W - 52, H - 40);
            this.spasi(c, '0px'); c.globalAlpha = 1;

            // Keterangan utama (otomatis dipecah dan diperkecil agar muat) + label kecil di atasnya.
            let bawah = H - 100;
            const teks = this.keterangan.trim();
            c.textAlign = 'center'; c.fillStyle = warnaTeks;
            if (teks) {
                let ukuran = 66, baris;
                do { c.font = `800 ${ukuran}px ${FONT}`; baris = this.pecah(c, teks, W - 240); ukuran -= 4; } while ((baris.length > 2 && ukuran > 42) || (baris.length > 3));
                // Ratakan panjang baris: persempit lebar selama jumlah baris tetap.
                for (let lebar = W - 260; baris.length > 1 && lebar > 400; lebar -= 20) {
                    const coba = this.pecah(c, teks, lebar);
                    if (coba.length !== baris.length) break;
                    baris = coba;
                }
                const tinggi = ukuran + 4 + 8;
                baris.forEach((s, n) => c.fillText(s, W / 2, bawah - (baris.length - 1 - n) * tinggi));
                bawah -= baris.length * tinggi + 6;
            }
            if (this.label.trim()) {
                c.font = `500 32px ${FONT}`; this.spasi(c, '18px');
                c.fillText(this.label.trim(), W / 2 + 9, bawah);
                this.spasi(c, '0px');
            }
        },

        spasi(c, v) { if ('letterSpacing' in c) c.letterSpacing = v; },

        pecah(c, teks, maks) {
            const hasil = [];
            teks.split('\n').forEach(par => {
                let baris = '';
                par.split(/\s+/).filter(Boolean).forEach(k => {
                    const coba = baris ? baris + ' ' + k : k;
                    if (c.measureText(coba).width > maks && baris) { hasil.push(baris); baris = k; } else baris = coba;
                });
                if (baris) hasil.push(baris);
            });
            return hasil;
        },

        /** Hasil akhir → JPEG ringan (< 2 MB) → dipasang ke input "image". */
        async ekspor() {
            let kanvas = this.$refs.kanvas;
            if (! this.templat) {
                // Tanpa template: foto utuh apa adanya, sisi terpanjang maks. 1600 px.
                const f = this.foto, s = Math.min(1, 1600 / Math.max(f.width, f.height));
                kanvas = document.createElement('canvas');
                kanvas.width = Math.round(f.width * s); kanvas.height = Math.round(f.height * s);
                kanvas.getContext('2d').drawImage(f, 0, 0, kanvas.width, kanvas.height);
            }
            let mutu = 0.88, blob;
            do { blob = await new Promise(ok => kanvas.toBlob(ok, 'image/jpeg', mutu)); mutu -= 0.1; } while (blob && blob.size > 1900 * 1024 && mutu > 0.4);
            try {
                const dt = new DataTransfer();
                dt.items.add(new File([blob], 'foto-berita-' + Date.now() + '.jpg', { type: 'image/jpeg' }));
                this.$refs.berkas.files = dt.files;
            } catch (err) {
                alert('Peramban ini tidak mendukung pemasangan foto otomatis. Perbarui peramban lalu coba lagi.');
                throw err;
            }
            this.kotor = false;
        },
    };
}
</script>
@endpush
@endonce
