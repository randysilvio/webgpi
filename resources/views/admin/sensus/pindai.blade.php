@extends('layouts.app')

@section('title', 'Pindai Kartu Keluarga')

@section('content')
{{-- OCR berjalan di peramban (PaddleOCR via ppu-paddle-ocr, MIT): foto KK tidak dikirim ke server mana pun. --}}
<script type="importmap">
{ "imports": {
    "onnxruntime-web": "https://cdn.jsdelivr.net/npm/onnxruntime-web@1.26.0/dist/ort.all.bundle.min.mjs",
    "ppu-ocv/web": "https://cdn.jsdelivr.net/npm/ppu-ocv@4.0.1/index.web.js",
    "ppu-ocv/canvas-web": "https://cdn.jsdelivr.net/npm/ppu-ocv@4.0.1/index.canvas-web.js"
} }
</script>
<script src="{{ asset('js/pindai-kk.js') }}?v=2"></script>

<div class="space-y-6" x-data="pindaiKK(@js(old('anggota') ? ['nomor_kk' => old('nomor_kk'), 'alamat' => old('alamat_lengkap'), 'anggota' => array_values(old('anggota'))] : null))">
    <div class="page-head flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Pindai Kartu Keluarga</h1>
            <p class="page-sub">Foto KK, data terbaca otomatis, periksa sebentar, lalu simpan. Foto diproses di perangkat ini dan tidak diunggah.</p>
        </div>
        <a href="{{ route('admin.sensus.index', array_filter(['jemaat_id' => $jemaat?->id])) }}" class="btn-light"><i data-lucide="arrow-left"></i> Sensus</a>
    </div>

    <form method="POST" action="{{ route('admin.sensus.pindai.simpan') }}" class="space-y-6" @submit="mengirim = true">
        @csrf
        {{-- 1. Jemaat & foto --}}
        <div class="card card-body space-y-4">
            <div class="grid gap-4 md:grid-cols-3">
                @if($jemaatList->isNotEmpty())
                    <div>
                        <label class="label">Jemaat <span class="text-red-600">*</span></label>
                        <select name="jemaat_id" class="input" required onchange="location.href='{{ route('admin.sensus.pindai') }}?jemaat_id='+this.value">
                            <option value="">— pilih jemaat —</option>
                            @foreach($jemaatList as $j)<option value="{{ $j->id }}" @selected(old('jemaat_id', $jemaat?->id) == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="jemaat_id" value="{{ $jemaat?->id }}">
                    <div><label class="label">Jemaat</label><p class="font-medium text-slate-800 pt-2">{{ $jemaat?->nama_jemaat ?? '-' }}</p></div>
                @endif
                <div class="md:col-span-2">
                    <label class="label">Foto Kartu Keluarga</label>
                    <div class="flex flex-wrap gap-2">
                        <label class="btn-primary cursor-pointer"><i data-lucide="camera"></i> Ambil / pilih foto
                            <input type="file" accept="image/*" capture="environment" class="hidden" @change="pilihFoto($event)">
                        </label>
                        <button type="button" class="btn-light" x-show="gambar" @click="putar(-90)" title="Putar ke kiri"><i data-lucide="rotate-ccw"></i></button>
                        <button type="button" class="btn-light" x-show="gambar" @click="putar(90)" title="Putar ke kanan"><i data-lucide="rotate-cw"></i></button>
                        <button type="button" class="btn-primary" x-show="gambar" :disabled="sibuk" @click="baca()"><i data-lucide="scan-text"></i> <span x-text="sibuk ? 'Membaca…' : 'Baca ulang'"></span></button>
                        <button type="button" class="btn-ghost" @click="isiManual()" x-show="!hasil"><i data-lucide="keyboard"></i> Isi tanpa foto</button>
                    </div>
                    <p class="hint mt-2">Tips: letakkan KK di permukaan datar, cahaya terang tanpa bayangan, seluruh kartu masuk bingkai dan tidak miring.</p>
                </div>
            </div>
            <p class="text-sm" :class="galat ? 'text-red-700' : 'text-slate-600'" x-show="status" x-text="status"></p>
            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden" x-show="sibuk"><div class="h-full bg-brand-600 animate-pulse w-2/3"></div></div>
            <canvas x-ref="pratinjau" class="max-h-72 max-w-full rounded-lg border border-slate-200" x-show="gambar"></canvas>
        </div>

        {{-- 2. Periksa hasil --}}
        <template x-if="hasil">
            <div class="space-y-6">
                <div class="card card-body space-y-4">
                    <template x-for="c in hasil.catatan"><p class="text-sm text-amber-700"><i data-lucide="triangle-alert" class="w-4 h-4 inline"></i> <span x-text="c"></span></p></template>
                    <div class="grid gap-4 md:grid-cols-4">
                        <div>
                            <label class="label">No. KK</label>
                            <input type="text" name="nomor_kk" x-model="hasil.nomor_kk" class="input font-mono" maxlength="16" inputmode="numeric">
                            <p class="field-error" x-show="hasil.nomor_kk && hasil.nomor_kk.replace(/\D/g,'').length !== 16">No. KK harus 16 angka.</p>
                        </div>
                        <div class="md:col-span-3">
                            <label class="label">Alamat</label>
                            <input type="text" name="alamat_lengkap" x-model="hasil.alamat" class="input" maxlength="500">
                        </div>
                        <div>
                            <label class="label">Sektor pelayanan</label>
                            <input type="text" name="sektor_pelayanan" value="{{ old('sektor_pelayanan') }}" class="input" list="daftar-sektor" maxlength="50">
                            <datalist id="daftar-sektor">@foreach($sektorList as $s)<option value="{{ $s }}">@endforeach</datalist>
                        </div>
                        <div>
                            <label class="label">Unit pelayanan</label>
                            <input type="text" name="unit_pelayanan" value="{{ old('unit_pelayanan') }}" class="input" maxlength="50">
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head flex items-center justify-between">
                        <h2 class="card-title">Anggota keluarga (<span x-text="hasil.anggota.length"></span>)</h2>
                        <button type="button" class="btn-light btn-sm" @click="tambah()"><i data-lucide="user-plus"></i> Tambah baris</button>
                    </div>
                    <div class="table-wrap">
                        <table class="table-base text-sm">
                            <thead><tr>
                                <th>Nama lengkap</th><th>NIK</th><th>JK</th><th>Tempat lahir</th><th>Tgl lahir</th><th>Hubungan</th><th>Status nikah</th>
                                <th>Pendidikan</th><th>Pekerjaan</th><th>Gol. darah</th><th>Nama ayah</th><th>Nama ibu</th><th></th>
                            </tr></thead>
                            <tbody>
                            <template x-for="(a, i) in hasil.anggota" :key="i">
                                <tr class="align-top">
                                    <td><input type="text" :name="`anggota[${i}][nama_lengkap]`" x-model="a.nama_lengkap" class="input py-1 min-w-[11rem]" required></td>
                                    <td>
                                        <input type="text" :name="`anggota[${i}][nik]`" x-model="a.nik" class="input py-1 font-mono min-w-[10.5rem]" maxlength="16" inputmode="numeric">
                                        <template x-for="m in cekNik(a)"><p class="text-xs text-amber-700 mt-1" x-text="m"></p></template>
                                    </td>
                                    <td><select :name="`anggota[${i}][jenis_kelamin]`" x-model="a.jenis_kelamin" class="input py-1 min-w-[7.5rem]"><option value="">—</option>@foreach($pilihan['jk'] as $p)<option>{{ $p }}</option>@endforeach</select></td>
                                    <td><input type="text" :name="`anggota[${i}][tempat_lahir]`" x-model="a.tempat_lahir" class="input py-1 min-w-[7rem]"></td>
                                    <td><input type="date" :name="`anggota[${i}][tanggal_lahir]`" x-model="a.tanggal_lahir" class="input py-1">
                                        <p class="text-[11px] text-slate-500" x-show="a.dari_nik">diambil dari NIK</p></td>
                                    <td><select :name="`anggota[${i}][status_dalam_keluarga]`" x-model="a.status_dalam_keluarga" class="input py-1 min-w-[10rem]"><option value="">—</option>@foreach($pilihan['hubungan'] as $p)<option>{{ $p }}</option>@endforeach</select></td>
                                    <td><select :name="`anggota[${i}][status_pernikahan]`" x-model="a.status_pernikahan" class="input py-1 min-w-[9rem]"><option value="">—</option>@foreach($pilihan['nikah'] as $p)<option>{{ $p }}</option>@endforeach</select></td>
                                    <td><select :name="`anggota[${i}][pendidikan_terakhir]`" x-model="a.pendidikan_terakhir" class="input py-1 min-w-[10rem]"><option value="">—</option>@foreach($pilihan['pendidikan'] as $p)<option>{{ $p }}</option>@endforeach</select></td>
                                    <td><input type="text" :name="`anggota[${i}][pekerjaan_utama]`" x-model="a.pekerjaan_utama" class="input py-1 min-w-[9rem]"></td>
                                    <td><select :name="`anggota[${i}][golongan_darah]`" x-model="a.golongan_darah" class="input py-1 min-w-[5rem]"><option value="">—</option>@foreach($pilihan['darah'] as $p)<option>{{ $p }}</option>@endforeach</select></td>
                                    <td><input type="text" :name="`anggota[${i}][nama_ayah]`" x-model="a.nama_ayah" class="input py-1 min-w-[9rem]"></td>
                                    <td><input type="text" :name="`anggota[${i}][nama_ibu]`" x-model="a.nama_ibu" class="input py-1 min-w-[9rem]"></td>
                                    <td><button type="button" class="btn-icon text-red-600" @click="hasil.anggota.splice(i, 1)" title="Hapus baris"><i data-lucide="trash-2"></i></button></td>
                                </tr>
                            </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body flex flex-wrap items-center justify-between gap-3 border-t border-slate-100">
                        <p class="text-xs text-slate-500">Anggota yang NIK-nya sudah ada di jemaat ini akan diperbarui, bukan digandakan. Data gerejawi (baptis, sidi) dilengkapi kemudian.</p>
                        <button class="btn-primary" :disabled="mengirim || !hasil.anggota.length"><i data-lucide="save"></i> <span x-text="mengirim ? 'Menyimpan…' : 'Simpan ke data anggota'"></span></button>
                    </div>
                </div>
            </div>
        </template>
    </form>
</div>

<script>
    function pindaiKK(awal) {
        let layanan = null;
        const kosong = () => ({ nama_lengkap: '', nik: '', jenis_kelamin: '', tempat_lahir: '', tanggal_lahir: '', status_dalam_keluarga: '', status_pernikahan: '', pendidikan_terakhir: '', pekerjaan_utama: '', golongan_darah: '', nama_ayah: '', nama_ibu: '', dari_nik: false });

        return {
            hasil: awal ? { catatan: [], ...awal, anggota: awal.anggota.map((a) => ({ ...kosong(), ...a })) } : null,
            gambar: null, sudut: 0, sibuk: false, mengirim: false, status: '', galat: false,

            pilihFoto(e) {
                const berkas = e.target.files[0];
                if (!berkas) return;
                const img = new Image();
                img.onload = () => { this.gambar = img; this.sudut = 0; this.gambarKanvas(); this.baca(); };
                img.onerror = () => { this.status = 'Berkas bukan gambar yang dapat dibaca.'; this.galat = true; };
                img.src = URL.createObjectURL(berkas);
            },

            putar(derajat) { this.sudut = (this.sudut + derajat + 360) % 360; this.gambarKanvas(); },

            /** Gambar ke kanvas: diputar dan dikecilkan (sisi terpanjang maks. 2400 px). */
            gambarKanvas() {
                const img = this.gambar, kanvas = this.$refs.pratinjau;
                const skala = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight));
                const w = Math.round(img.naturalWidth * skala), h = Math.round(img.naturalHeight * skala);
                const tegak = this.sudut % 180 !== 0;
                kanvas.width = tegak ? h : w; kanvas.height = tegak ? w : h;
                const ctx = kanvas.getContext('2d');
                ctx.save();
                ctx.translate(kanvas.width / 2, kanvas.height / 2);
                ctx.rotate(this.sudut * Math.PI / 180);
                ctx.drawImage(img, -w / 2, -h / 2, w, h);
                ctx.restore();
            },

            async siapkanOcr() {
                if (layanan) return layanan;
                this.status = 'Menyiapkan pembaca teks (sekali saja, ±15 MB; berikutnya lebih cepat)…';
                const mod = await import('https://cdn.jsdelivr.net/npm/ppu-paddle-ocr@6.12.0/web/index.js');
                const svc = new mod.PaddleOcrService({ recognition: { strategy: 'per-box', mainThreadYieldMs: 16 } });
                await svc.initialize();
                layanan = svc;
                return svc;
            },

            async baca() {
                if (!this.gambar || this.sibuk) return;
                this.sibuk = true; this.galat = false;
                try {
                    const svc = await this.siapkanOcr();
                    this.status = 'Membaca kartu keluarga…';
                    const mulai = performance.now();
                    const res = await svc.recognize(this.$refs.pratinjau, { flatten: true, noCache: true });
                    const data = window.PindaiKK.urai(res.results || []);
                    this.hasil = { ...data, anggota: data.anggota.length ? data.anggota : [kosong()] };
                    const detik = ((performance.now() - mulai) / 1000).toFixed(1);
                    this.status = data.anggota.length
                        ? `Terbaca ${data.anggota.length} anggota dalam ${detik} detik. Periksa kolom berwarna kuning, lalu simpan.`
                        : 'Tabel anggota tidak terbaca. Coba putar foto, foto ulang lebih dekat, atau isi manual.';
                    this.galat = !data.anggota.length;
                } catch (e) {
                    console.error(e);
                    this.status = 'Pembaca teks gagal dimuat (periksa koneksi internet), atau peramban terlalu lama. Anda tetap dapat mengisi manual.';
                    this.galat = true;
                    if (!this.hasil) this.isiManual();
                } finally {
                    this.sibuk = false;
                    this.$nextTick(() => window.lucide && lucide.createIcons());
                }
            },

            isiManual() { this.hasil = { nomor_kk: '', alamat: '', catatan: [], anggota: [kosong()] }; this.$nextTick(() => window.lucide && lucide.createIcons()); },
            tambah() { this.hasil.anggota.push(kosong()); this.$nextTick(() => window.lucide && lucide.createIcons()); },

            /** Pemeriksaan NIK: 16 angka, dan cocok dengan tanggal lahir & jenis kelamin. */
            cekNik(a) {
                const nik = String(a.nik || '').replace(/\D/g, '');
                if (!nik) return [];
                if (nik.length !== 16) return [`NIK ${nik.length} angka, harus 16.`];
                const isi = window.PindaiKK.uraiNik(nik);
                if (!isi) return ['Tanggal di dalam NIK tidak sah.'];
                const pesan = [];
                if (a.tanggal_lahir && a.tanggal_lahir.slice(2) !== isi.tanggal_lahir.slice(2)) pesan.push('Tgl lahir tidak cocok dengan NIK.');
                if (a.jenis_kelamin && a.jenis_kelamin !== isi.jenis_kelamin) pesan.push('JK tidak cocok dengan NIK.');
                return pesan;
            },
        };
    }
</script>
@endsection
