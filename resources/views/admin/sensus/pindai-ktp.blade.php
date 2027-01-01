@extends('layouts.app')

@section('title', 'Pindai KTP')

@section('content')
{{-- OCR berjalan di peramban (PaddleOCR via ppu-paddle-ocr, MIT): foto KTP tidak dikirim ke server mana pun. --}}
<script type="importmap">
{ "imports": {
    "onnxruntime-web": "https://cdn.jsdelivr.net/npm/onnxruntime-web@1.26.0/dist/ort.all.bundle.min.mjs",
    "ppu-ocv/web": "https://cdn.jsdelivr.net/npm/ppu-ocv@4.0.1/index.web.js",
    "ppu-ocv/canvas-web": "https://cdn.jsdelivr.net/npm/ppu-ocv@4.0.1/index.canvas-web.js"
} }
</script>
<script src="{{ asset('js/pindai-kk.js') }}?v=6"></script>
@include('admin.sensus._sektor-js')

<div class="space-y-6" x-data="pindaiKTP(@js([
        'jemaatId' => $jemaat?->id,
        'target' => $target,
        'keluarga' => $keluarga,
        'urlCocok' => route('admin.sensus.ktp.cocok'),
        'urlCari' => route('admin.sensus.ktp.cari'),
        'kolom' => array_keys($label->all()),
    ]))">
    <div class="page-head flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Pindai KTP</h1>
            <p class="page-sub">Foto KTP elektronik: data pribadi terbaca otomatis, dicocokkan dengan data jemaat, lalu data keluarga ikut diperbarui. Foto diproses di perangkat ini dan tidak diunggah.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.sensus.pindai', array_filter(['jemaat_id' => $jemaat?->id])) }}" class="btn-light">Pindai KK</a>
            <a href="{{ route('admin.sensus.index', array_filter(['jemaat_id' => $jemaat?->id])) }}" class="btn-light">Sensus</a>
        </div>
    </div>

    {{-- Keluarga yang sedang dikerjakan: siapa saja yang KTP/NIK-nya sudah lengkap. --}}
    <template x-if="keluarga">
        <div class="card card-body">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold text-slate-800">Keluarga <span x-text="keluarga.kepala"></span>
                    <span class="font-normal text-slate-500" x-show="keluarga.nomor_kk">· KK <span x-text="keluarga.nomor_kk"></span></span></p>
                <p class="text-xs text-slate-500">Pilih anggota untuk memindai KTP-nya, atau pindai KTP orang baru lalu masukkan ke keluarga ini.</p>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                <template x-for="s in keluarga.keluarga" :key="s.id">
                    <a :href="`?anggota=${s.id}`" class="inline-flex items-center gap-1.5 rounded-md border px-3 py-1.5 text-sm hover:bg-slate-50"
                       :class="target && target.id === s.id ? 'border-brand-600 bg-brand-50' : 'border-slate-200'">
                        <span x-text="s.nama"></span><span class="text-slate-400 text-xs" x-text="s.hubungan || ''"></span>
                    </a>
                </template>
            </div>
        </div>
    </template>

    <form method="POST" action="{{ route('admin.sensus.ktp.simpan') }}" class="space-y-6 offline-ready" data-luring-label="Pindai KTP" data-luring-ringkas="[name='nilai[nama_lengkap]']" @submit="mengirim = true"
          @luring-tersimpan="mengirim = false; ktp = null; cocok = null; gambar = null; pdf = null; teksPdf = null; tanpaCek = false; status = 'Tersimpan di perangkat; dikirim otomatis saat sinyal kembali. Silakan pindai KTP berikutnya.'">
        @csrf
        <div class="card card-body space-y-4">
            <div class="grid gap-4 md:grid-cols-3">
                @if($jemaatList->isNotEmpty() && ! $keluarga)
                    <div>
                        <label class="label">Jemaat <span class="text-red-600">*</span></label>
                        <select name="jemaat_id" class="input" required onchange="location.href='{{ route('admin.sensus.ktp') }}?jemaat_id='+this.value">
                            <option value="">Pilih jemaat</option>
                            @foreach($jemaatList as $j)<option value="{{ $j->id }}" @selected($jemaat?->id == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="jemaat_id" value="{{ $jemaat?->id }}">
                    <div><label class="label">Jemaat</label><p class="font-medium text-slate-800 pt-2">{{ $jemaat?->nama_jemaat ?? '-' }}</p></div>
                @endif
                @include('admin.sensus._sektor')
                <div class="md:col-span-3">
                    <label class="label">Foto atau PDF KTP <span x-show="target" class="font-normal text-slate-500">— untuk <b x-text="target?.nama"></b></span></label>
                    <div class="flex flex-wrap gap-2">
                        <label class="btn-primary cursor-pointer" :class="!bolehPindai() && 'opacity-50 pointer-events-none'">Ambil foto
                            <input type="file" accept="image/*" capture="environment" class="hidden" @change="pilihFoto($event)">
                        </label>
                        <label class="btn-light cursor-pointer" :class="!bolehPindai() && 'opacity-50 pointer-events-none'" title="Foto dari galeri atau hasil scanner (PDF/JPG)">Unggah foto / PDF
                            <input type="file" accept="image/*,application/pdf,.pdf" class="hidden" @change="pilihFoto($event)">
                        </label>
                        <select class="input w-auto py-1" x-show="pdf && pdf.jumlah > 1" x-model.number="halaman" @change="muatHalaman()" title="Halaman PDF">
                            <template x-for="n in (pdf ? pdf.jumlah : 0)" :key="n"><option :value="n" x-text="`Halaman ${n}`"></option></template>
                        </select>
                        <button type="button" class="btn-light" x-show="gambar" @click="putar(-90)" title="Putar ke kiri"><i data-lucide="rotate-ccw"></i></button>
                        <button type="button" class="btn-light" x-show="gambar" @click="putar(90)" title="Putar ke kanan"><i data-lucide="rotate-cw"></i></button>
                        <button type="button" class="btn-primary" x-show="gambar" :disabled="sibuk" @click="baca()"><span x-text="sibuk ? 'Membaca…' : 'Baca ulang'"></span></button>
                        <button type="button" class="btn-light text-red-700" x-show="ktp" @click="buang()" title="Hasil pindai ini tidak disimpan">&times; Buang hasil</button>
                        <button type="button" class="btn-ghost" @click="isiManual()" x-show="!ktp && bolehPindai()">Isi tanpa foto</button>
                    </div>
                    <p class="hint mt-2" x-show="bolehPindai()">Tips: KTP diletakkan di permukaan gelap dan datar, tanpa pantulan lampu/flash, kartu memenuhi bingkai. Hasil scanner (PDF/JPG) juga bisa; bila satu halaman berisi KTP depan & belakang, area KTP dicari otomatis.</p>
                    <p class="hint mt-2 text-amber-700" x-show="!bolehPindai()" x-text="jemaatId ? 'Pilih sektor terlebih dahulu.' : 'Pilih jemaat terlebih dahulu.'"></p>
                </div>
            </div>
            <p class="text-sm" :class="galat ? 'text-red-700' : 'text-slate-600'" x-show="status" x-text="status"></p>
            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden" x-show="sibuk"><div class="h-full bg-brand-600 animate-pulse w-2/3"></div></div>
            <canvas x-ref="pratinjau" class="max-h-60 max-w-full rounded-lg border border-slate-200" x-show="gambar"></canvas>
        </div>

        <template x-if="ktp">
            <div class="space-y-6">
                {{-- Catatan baca & kecocokan --}}
                <div class="space-y-2">
                    <template x-for="c in ktp.catatan"><p class="text-sm text-amber-700"><span x-text="c"></span></p></template>
                    <p class="text-sm text-amber-700" x-show="bedaAgama()">Agama tertulis di KTP: <b x-text="ktp.agama"></b>. Pilih keterangan “Beda agama” bila orang ini hanya dicatat sebagai anggota keluarga: statusnya Tidak Aktif dan tidak dihitung.</p>
                    <p class="text-sm text-amber-700" x-show="ktp.kewarganegaraan && ktp.kewarganegaraan !== 'WNI'">Kewarganegaraan: <b x-text="ktp.kewarganegaraan"></b>.</p>
                    <div class="alert alert-danger" x-show="lain"><span>NIK ini sudah tercatat atas nama <b x-text="lain"></b>. Perpindahan warga antarjemaat dilakukan dengan surat atestasi.</span></div>
                    <div class="alert alert-info" x-show="cocok && kemungkinan && !yakin"><div class="flex-1 space-y-2">
                            <p>Sudah ada warga yang mungkin orang yang sama. Pilih dulu supaya tidak tercatat dua kali.</p>
                            <template x-for="c in calon" :key="c.id">
                                <div class="flex flex-wrap items-center gap-2"><span class="flex-1"><b x-text="c.nama"></b> (<span x-text="[c.nilai.tanggal_lahir ? 'lahir ' + tampil('tanggal_lahir', c.nilai.tanggal_lahir) : 'tanggal lahir belum ada', c.hubungan, 'keluarga ' + c.kepala].filter(Boolean).join(', ')"></span>)</span>
                                    <button type="button" class="btn-primary btn-sm" @click="cocok = c; yakin = true; ikutiKeluarga()">Ya, orang ini</button></div>
                            </template>
                        </div>
                        <button type="button" class="btn-light btn-sm" @click="cocok = null; kemungkinan = false; bukanSama = true; orang = { keadaan: bedaAgama() ? 'beda_agama' : 'tinggal', tempat_rantau: '', sektor_lain: '', unit_lain: '' }">Bukan, orang baru</button>
                    </div>
                </div>

                {{-- A. Sudah terdaftar: perbandingan --}}
                <template x-if="cocok && (!kemungkinan || yakin)">
                    <div class="card">
                        <div class="card-head flex flex-wrap items-center justify-between gap-2">
                            <h2 class="card-title">Perbarui data <a :href="cocok.url" class="text-brand-700 hover:underline" x-text="cocok.nama" target="_blank"></a></h2>
                            <span class="text-xs text-slate-500">Centang kolom yang diambil dari KTP. Kolom yang sama tidak diubah.</span>
                        </div>
                        <input type="hidden" name="anggota_id" :value="cocok.id">
                        <div class="table-wrap">
                            <table class="table-base text-sm">
                                <thead><tr><th class="w-10"></th><th>Kolom</th><th>Data sekarang</th><th>Dari KTP</th></tr></thead>
                                <tbody>
                                    <template x-for="k in cfg.kolom" :key="k">
                                        <tr :class="sama(k) ? 'text-slate-400' : ''">
                                            <td><input type="checkbox" name="kolom[]" :value="k" x-model="pilih" x-show="!sama(k) && ktp[k]"></td>
                                            <td class="font-medium" x-text="label[k]"></td>
                                            <td x-text="tampil(k, cocok.nilai[k]) || '—'"></td>
                                            <td>
                                                @include('admin.sensus._isian-ktp')
                                                <p class="text-xs text-slate-500" x-show="!sama(k) && cocok.nilai[k] && ['nama_lengkap','status_pernikahan','pekerjaan_utama'].includes(k)">KTP bisa lebih lama dari data gereja; centang bila memang benar.</p>
                                                <p class="text-xs text-slate-500" x-show="sama(k)">sama</p>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>

                {{-- B. Belum terdaftar: anggota baru --}}
                <template x-if="!lain && !cocok">
                    <div class="card">
                        <input type="hidden" name="bukan_sama" :value="bukanSama ? 1 : 0">
                        <div class="card-head"><h2 class="card-title">Warga baru dari KTP</h2></div>
                        <div class="card-body space-y-5">
                            <div class="grid gap-4 md:grid-cols-4">
                                <template x-for="k in cfg.kolom" :key="k">
                                    <div :class="k === 'nama_lengkap' ? 'md:col-span-2' : ''">
                                        <label class="label" x-text="label[k]"></label>
                                        @include('admin.sensus._isian-ktp')
                                    </div>
                                </template>
                            </div>
                            <div class="grid gap-4 md:grid-cols-2">
                                <label class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer" :class="tujuan === 'keluarga' ? 'border-brand-600 bg-brand-50/40' : 'border-slate-200'">
                                    <input type="radio" name="tujuan" value="keluarga" x-model="tujuan" class="mt-1">
                                    <span class="flex-1 space-y-2">
                                        <span class="font-semibold block">Masukkan ke keluarga yang sudah ada</span>
                                        <template x-if="tujuan === 'keluarga'">
                                            <span class="block space-y-2">
                                                <input type="hidden" name="keluarga_id" :value="keluargaPilih?.id">
                                                <span class="block" x-show="keluargaPilih">Keluarga: <b x-text="keluargaPilih?.teks"></b> <button type="button" class="text-xs text-brand-700 underline" @click="keluargaPilih = null">ganti</button></span>
                                                <span class="block relative" x-show="!keluargaPilih">
                                                    <input type="text" class="input" placeholder="Ketik nama anggota keluarga / No. KK…" x-model="q" @input.debounce.300ms="cari()">
                                                    <span class="absolute z-10 mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-lg max-h-64 overflow-auto" x-show="hasilCari.length">
                                                        <template x-for="o in hasilCari" :key="o.id">
                                                            <button type="button" class="block w-full text-left px-3 py-2 hover:bg-slate-50" @click="pilihKeluarga(o)">
                                                                <span class="block font-medium" x-text="o.teks"></span><span class="block text-xs text-slate-500" x-text="o.info"></span>
                                                            </button>
                                                        </template>
                                                    </span>
                                                </span>
                                                <span class="block">
                                                    <span class="text-sm text-slate-600">Sebagai</span>
                                                    <select name="status_dalam_keluarga" class="input py-1 mt-1">
                                                        @foreach(['Kepala Keluarga', 'Istri', 'Anak', 'Famili Lain'] as $h)<option @selected($h === 'Anak')>{{ $h }}</option>@endforeach
                                                    </select>
                                                    <span class="block text-xs text-slate-500 mt-1">Ibu dapat dipilih sebagai kepala keluarga bila ayah sudah meninggal, pindah, atau tercatat Tidak Aktif.</span>
                                                </span>
                                            </span>
                                        </template>
                                    </span>
                                </label>
                                <label class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer" :class="tujuan === 'baru' ? 'border-brand-600 bg-brand-50/40' : 'border-slate-200'">
                                    <input type="radio" name="tujuan" value="baru" x-model="tujuan" class="mt-1">
                                    <span><span class="font-semibold block">Keluarga baru</span><span class="text-sm text-slate-500">Pemilik KTP menjadi kepala keluarga. Anggota lain bisa ditambah dengan pindai KK atau KTP berikutnya.</span></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- C. Data keluarga --}}
                <div class="card" x-show="!lain">
                    <div class="card-head"><h2 class="card-title">Data keluarga</h2></div>
                    <div class="card-body space-y-4">
                        <div>
                            <label class="label">Alamat (dari KTP)</label>
                            <input type="text" name="alamat_lengkap" x-model="ktp.alamat" class="input" maxlength="500">
                            <p class="hint" x-show="alamatSekarang()">Alamat tercatat: <span x-text="alamatSekarang()"></span></p>
                            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm">
                                <label class="inline-flex items-center gap-2"><input type="radio" name="terapkan_alamat" value="keluarga" x-model="terapkanAlamat"> Untuk seluruh keluarga</label>
                                <label class="inline-flex items-center gap-2"><input type="radio" name="terapkan_alamat" value="sendiri" x-model="terapkanAlamat"> Orang ini saja</label>
                                <label class="inline-flex items-center gap-2"><input type="radio" name="terapkan_alamat" value="" x-model="terapkanAlamat"> Jangan ubah alamat</label>
                            </div>
                        </div>
                        <div class="grid gap-4 md:grid-cols-3">
                            <div x-show="!cocok || ['Aktif', 'Tidak Aktif'].includes(cocok.status)">
                                <label class="label">Keterangan <span class="font-normal text-slate-500">(orang ini)</span></label>
                                @include('admin.sensus._keadaan', ['o' => 'orang', 'nama' => ["'keadaan'", "'tempat_rantau'", "'sektor_lain'", "'unit_lain'"], 'biasa' => 'cocok'])
                                <p class="hint" x-show="['merantau', 'beda_agama'].includes(orang.keadaan)">Dicatat Tidak Aktif: tetap dalam keluarga, tidak masuk hitungan jiwa dan sentralisasi.</p>
                            </div>
                            <div>
                                <label class="label">No. KK <span class="font-normal text-slate-500">(seluruh keluarga)</span></label>
                                <input type="text" name="nomor_kk" x-model="nomorKk" class="input font-mono" maxlength="16" inputmode="numeric">
                                <p class="field-error" x-show="nomorKk && nomorKk.replace(/\D/g,'').length !== 16">No. KK harus 16 angka.</p>
                            </div>
                            <div>
                                <p class="label">Sektor / unit keluarga</p>
                                <p class="pt-2 font-medium text-slate-800"><span x-text="nilaiSektor() || 'Belum ditentukan'"></span><span x-show="nilaiUnit()"> / <span x-text="nilaiUnit()"></span></span></p>
                                <p class="hint">Ubah di bagian atas bila perlu.</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                            <p class="text-xs text-slate-500">No. KK, sektor, dan unit berlaku untuk semua anggota serumah, kecuali yang dicatat tinggal di sektor lain. Data gerejawi (baptis, sidi) dilengkapi di halaman anggota.</p>
                            <p x-show="tanpaCek" class="w-full text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Tanpa sinyal: belum bisa dicek apakah orang ini sudah terdaftar. Bila disimpan, data dikirim saat sinyal kembali dan server memeriksa supaya orang yang sudah terdaftar tidak dibuat dua kali.</p>
                            <button class="btn-primary" :disabled="mengirim || (cocok && kemungkinan && !yakin) || (!cocok && tujuan === 'keluarga' && !keluargaPilih)">
                                <span x-text="mengirim ? 'Menyimpan…' : 'Simpan'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </form>
</div>

<script>
    function pindaiKTP(cfg) {
        let layanan = null;
        let dokPdf = null; // di luar state Alpine: objek pdf.js tidak boleh dibungkus Proxy
        const PILIHAN = @js($pilihan);
        const JENIS = { jenis_kelamin: 'jk', golongan_darah: 'darah', status_pernikahan: 'nikah' };
        const IDENTITAS = ['nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'golongan_darah'];
        const kosong = () => ({ nik: '', nama_lengkap: '', tempat_lahir: '', tanggal_lahir: '', jenis_kelamin: '', golongan_darah: '', status_pernikahan: '', pekerjaan_utama: '', alamat: '', agama: '', kewarganegaraan: '', catatan: [] });
        const rata = (v) => String(v || '').toLowerCase().replace(/[\s.,]/g, '');

        const keluargaAwal = cfg.keluarga ? { sektor: cfg.keluarga.sektor, unit: cfg.keluarga.unit } : null;
        const orangBaru = () => ({ keadaan: 'tinggal', tempat_rantau: '', sektor_lain: '', unit_lain: '' });

        return {
            ...window.pilihSektor(keluargaAwal),
            orang: orangBaru(),
            cfg, label: @js($label),
            jemaatId: cfg.jemaatId, target: cfg.target, keluarga: cfg.keluarga,
            gambar: null, sudut: 0, sibuk: false, mengirim: false, status: '', galat: false, pdf: null, halaman: 1, teksPdf: null,
            ktp: null, cocok: null, kemungkinan: false, yakin: false, calon: [], bukanSama: false, lain: null, pilih: [],
            tujuan: cfg.keluarga ? 'keluarga' : 'baru',
            keluargaPilih: cfg.keluarga ? { id: cfg.keluarga.id, teks: 'Keluarga ' + cfg.keluarga.kepala } : null,
            q: '', hasilCari: [], terapkanAlamat: '', nomorKk: '', tanpaCek: false,

            JENIS, PILIHAN,

            pilihFoto(e) {
                const berkas = e.target.files[0];
                if (!berkas) return;
                this.pdf = null; this.teksPdf = null;
                if (berkas.type === 'application/pdf' || /\.pdf$/i.test(berkas.name)) { e.target.value = ''; return this.bukaPdf(berkas); }
                const img = new Image();
                img.onload = () => { this.gambar = img; this.sudut = 0; this.gambarKanvas(); this.baca(); };
                img.onerror = () => { this.status = 'Berkas bukan gambar yang dapat dibaca.'; this.galat = true; };
                img.src = URL.createObjectURL(berkas);
                e.target.value = '';
            },
            async bukaPdf(berkas) {
                this.sibuk = true; this.galat = false; this.status = 'Membuka PDF…';
                try {
                    const r = await window.PindaiKK.bukaPdf(berkas);
                    dokPdf = r.dok; this.pdf = { jumlah: r.jumlah }; this.halaman = 1;
                } catch (e) {
                    console.error(e);
                    this.status = 'PDF tidak dapat dibuka (rusak, dikunci kata sandi, atau koneksi internet terputus).';
                    this.galat = true; this.sibuk = false;
                    return;
                }
                this.sibuk = false;
                // Cari otomatis halaman yang berisi KTP (maks. 5 halaman).
                for (let n = 1; n <= Math.min(this.pdf.jumlah, 5); n++) {
                    this.halaman = n;
                    if (await this.muatHalaman()) return;
                }
            },
            async muatHalaman() {
                if (!dokPdf) return;
                this.sibuk = true; this.status = `Menyiapkan halaman ${this.halaman} dari ${this.pdf.jumlah}…`;
                try {
                    const { kanvas, teks } = await window.PindaiKK.halamanPdf(dokPdf, this.halaman, 3500);
                    this.gambar = kanvas; this.teksPdf = teks; this.sudut = 0;
                    this.gambarKanvas();
                } catch (e) {
                    console.error(e);
                    this.status = 'Halaman PDF gagal ditampilkan.'; this.galat = true;
                    return;
                } finally { this.sibuk = false; }
                return await this.baca();
            },
            putar(derajat) { this.sudut = (this.sudut + derajat + 360) % 360; this.gambarKanvas(); },
            gambarKanvas() {
                const img = this.gambar, kanvas = this.$refs.pratinjau;
                const lebar = img.naturalWidth || img.width, tinggi = img.naturalHeight || img.height;
                // Foto kecil diperbesar; halaman PDF (KTP kecil di kertas A4) dipertahankan tajam.
                const skala = Math.min(2, (this.pdf ? 3500 : 2000) / Math.max(lebar, tinggi));
                const w = Math.round(lebar * skala), h = Math.round(tinggi * skala);
                const tegak = this.sudut % 180 !== 0;
                kanvas.width = tegak ? h : w; kanvas.height = tegak ? w : h;
                const ctx = kanvas.getContext('2d');
                ctx.save(); ctx.translate(kanvas.width / 2, kanvas.height / 2); ctx.rotate(this.sudut * Math.PI / 180);
                ctx.drawImage(img, -w / 2, -h / 2, w, h); ctx.restore();
            },
            async siapkanOcr() {
                if (layanan) return layanan;
                this.status = 'Menyiapkan pembaca teks (sekali saja, ±15 MB; berikutnya lebih cepat)…';
                const mod = await import('https://cdn.jsdelivr.net/npm/ppu-paddle-ocr@6.12.0/web/index.js');
                const svc = new mod.PaddleOcrService({ recognition: { strategy: 'per-box', mainThreadYieldMs: 16 } });
                await svc.initialize();
                return (layanan = svc);
            },
            async baca() {
                if (!this.gambar || this.sibuk) return false;
                this.sibuk = true; this.galat = false;
                try {
                    const mulai = performance.now();
                    let data = this.teksPdf && this.sudut === 0 ? window.PindaiKK.uraiKtp(this.teksPdf) : null;
                    if (!data || (!data.nik && !data.nama_lengkap)) {
                        const svc = await this.siapkanOcr();
                        this.status = 'Membaca KTP…';
                        const res = await svc.recognize(this.$refs.pratinjau, { flatten: true, noCache: true });
                        data = window.PindaiKK.uraiKtp(res.results || []);
                        // KTP kecil di halaman scan: perbesar area KTP lalu baca ulang.
                        const potong = window.PindaiKK.areaKtp(res.results || [], this.$refs.pratinjau);
                        if (potong) {
                            this.status = 'Memperbesar area KTP…';
                            const res2 = await svc.recognize(potong, { flatten: true, noCache: true });
                            const data2 = window.PindaiKK.uraiKtp(res2.results || []);
                            if (window.PindaiKK.skorKtp(data2) >= window.PindaiKK.skorKtp(data)) data = data2;
                        }
                    }
                    const detik = ((performance.now() - mulai) / 1000).toFixed(1);
                    if (!data.nik && !data.nama_lengkap) {
                        this.status = 'KTP tidak terbaca. Coba putar foto, foto ulang lebih dekat tanpa pantulan cahaya, atau isi manual.';
                        this.galat = true;
                        if (!this.ktp) this.isiManual();
                        return false;
                    }
                    this.status = 'Mencocokkan dengan data jemaat…';
                    await this.pakai(data);
                    this.status = `KTP terbaca dalam ${detik} detik. Periksa isian, lalu simpan.`;
                    return true;
                } catch (e) {
                    console.error(e);
                    this.status = 'Pembaca teks gagal dimuat (periksa koneksi internet). Anda tetap dapat mengisi manual.';
                    this.galat = true;
                    if (!this.ktp) this.isiManual();
                } finally {
                    this.sibuk = false;
                    this.$nextTick(() => window.lucide && lucide.createIcons());
                }
            },
            isiManual() { this.pakai(kosong()); },
            bolehPindai() { return !!this.jemaatId && this.sektorSiap(); },
            bedaAgama() { return !!this.ktp?.agama && !/kristen|protestan/i.test(this.ktp.agama); },
            buang() {
                Object.assign(this, { ktp: null, cocok: null, lain: null, gambar: null, pdf: null, teksPdf: null, kemungkinan: false, yakin: false, tanpaCek: false, galat: false, pilih: [],
                    orang: orangBaru(), status: 'Hasil pindai dibuang; tidak ada yang disimpan.' });
            },
            pilihKeluarga(o) {
                this.keluargaPilih = o; this.hasilCari = []; this.q = '';
                if (o.sektor) this.aturSektor({ sektor: o.sektor, unit: o.unit });
            },

            /** Hasil KTP → cocokkan dengan data jemaat → isi bawaan data keluarga. */
            async pakai(data) {
                this.ktp = { ...kosong(), ...data };
                this.lain = null; this.calon = []; this.bukanSama = false; this.yakin = false; this.kemungkinan = false; this.tanpaCek = false;
                if (this.target) {
                    this.cocok = this.target;
                } else if (data.nik || data.nama_lengkap) {
                    const url = new URL(this.cfg.urlCocok, location.href);
                    Object.entries({ jemaat_id: this.jemaatId, nik: data.nik, nama: data.nama_lengkap, tanggal_lahir: data.tanggal_lahir, jenis_kelamin: data.jenis_kelamin, keluarga_id: this.keluarga?.id }).forEach(([k, v]) => url.searchParams.set(k, v || ''));
                    const r = await fetch(url, { headers: { Accept: 'application/json' } }).then((x) => x.json()).catch(() => ({ tanpaCek: true }));
                    this.tanpaCek = !!r.tanpaCek;
                    this.cocok = r.anggota || null; this.kemungkinan = !!r.kemungkinan; this.calon = r.calon || []; this.lain = r.lain || null;
                } else {
                    this.cocok = null;
                }
                this.ikutiKeluarga();
            },
            /** Isian keluarga dan keterangan mengikuti orang yang cocok, atau keluarga yang sedang dikerjakan. */
            ikutiKeluarga() {
                const acuan = this.cocok || this.keluarga;
                this.nomorKk = acuan?.nomor_kk || '';
                // Keluarga yang sudah punya sektor mengikuti datanya; selain itu memakai pilihan petugas sebelum memindai.
                if (acuan?.sektor) this.aturSektor({ sektor: acuan.sektor, unit: acuan.unit });
                this.orang = this.cocok
                    ? { keadaan: this.cocok.keadaan, tempat_rantau: this.cocok.tempat_rantau, sektor_lain: this.cocok.sektor_lain, unit_lain: this.cocok.unit_lain }
                    : { ...orangBaru(), keadaan: this.bedaAgama() ? 'beda_agama' : 'tinggal' };
                this.terapkanAlamat = this.cocok
                    ? (this.cocok.hubungan === 'Kepala Keluarga' ? 'keluarga' : (this.cocok.alamat ? '' : 'sendiri'))
                    : (this.tujuan === 'baru' ? 'keluarga' : '');
                this.aturCentang();
                this.$nextTick(() => window.lucide && lucide.createIcons());
            },

            sama(k) { return this.cocok && rata(this.cocok.nilai[k]) === rata(this.ktp[k]); },
            /** Centang bawaan: kolom kosong dan identitas (NIK, lahir, JK, darah) diambil; nama/status/pekerjaan menunggu petugas. */
            aturCentang() {
                if (!this.cocok || !this.ktp) { this.pilih = []; return; }
                this.pilih = this.cfg.kolom.filter((k) => this.ktp[k] && !this.sama(k) && (!this.cocok.nilai[k] || IDENTITAS.includes(k)));
            },
            alamatSekarang() { return (this.cocok || (this.tujuan === 'keluarga' ? this.keluarga : null))?.alamat || ''; },
            tampil(k, v) {
                if (k === 'tanggal_lahir' && v) { const [y, m, d] = v.split('-'); return `${d}-${m}-${y}`; }
                return v;
            },
            async cari() {
                if (this.q.trim().length < 2) { this.hasilCari = []; return; }
                const url = new URL(this.cfg.urlCari, location.href);
                url.searchParams.set('jemaat_id', this.jemaatId); url.searchParams.set('q', this.q.trim());
                this.hasilCari = await fetch(url, { headers: { Accept: 'application/json' } }).then((r) => r.json()).catch(() => []);
            },
        };
    }
</script>
@endsection
