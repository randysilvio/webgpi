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
<script src="{{ asset('js/pindai-kk.js') }}?v=6"></script>
@include('admin.sensus._sektor-js')

<div class="space-y-6" x-data="pindaiKK(@js(old('anggota') ? ['nomor_kk' => old('nomor_kk'), 'alamat' => old('alamat_lengkap'), 'sektor' => old('sektor_pelayanan'), 'unit' => old('unit_pelayanan'), 'anggota' => array_values(old('anggota'))] : null), @js($tujuan))">
    <div class="page-head flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Pindai Kartu Keluarga</h1>
            <p class="page-sub">Pilih sektor, foto KK, periksa tabel hasilnya, lalu simpan. Belum ada yang tersimpan sebelum tombol Simpan ditekan. Foto diproses di perangkat ini dan tidak diunggah.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.sensus.ktp', array_filter(['jemaat_id' => $jemaat?->id])) }}" class="btn-light">Pindai KTP</a>
            <a href="{{ route('admin.sensus.index', array_filter(['jemaat_id' => $jemaat?->id])) }}" class="btn-light">Sensus</a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.sensus.pindai.simpan') }}" class="space-y-6 offline-ready" data-luring-label="Pindai KK" data-luring-ringkas="[name='nomor_kk']" @submit="mengirim = true"
          @luring-tersimpan="mengirim = false; hasil = null; terhapus = null; gambar = null; pdf = null; teksPdf = null; status = 'Tersimpan di perangkat; dikirim otomatis saat sinyal kembali. Silakan pindai KK berikutnya.'">
        @csrf
        {{-- 1. Jemaat, sektor/unit, lalu foto --}}
        <div class="card card-body space-y-4">
            <div class="grid gap-4 md:grid-cols-3">
                @if($jemaatList->isNotEmpty())
                    <div>
                        <label class="label">Jemaat <span class="text-red-600">*</span></label>
                        <select name="jemaat_id" class="input" required onchange="location.href='{{ route('admin.sensus.pindai') }}?jemaat_id='+this.value">
                            <option value="">Pilih jemaat</option>
                            @foreach($jemaatList as $j)<option value="{{ $j->id }}" @selected(old('jemaat_id', $jemaat?->id) == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="jemaat_id" value="{{ $jemaat?->id }}">
                    <div><label class="label">Jemaat</label><p class="font-medium text-slate-800 pt-2">{{ $jemaat?->nama_jemaat ?? '-' }}</p></div>
                @endif
                <div class="md:col-span-3">
                    <label class="label" for="cari-keluarga">Lengkapi keluarga yang sudah ada <span class="font-normal text-slate-500">(boleh dikosongkan)</span></label>
                    <input type="hidden" name="keluarga_id" :value="tujuan?.id || ''">
                    <p class="text-sm" x-show="tujuan">Semua orang di KK ini masuk ke keluarga <b x-text="tujuan?.teks"></b>
                        <span x-show="tujuan?.anggota" x-text="`(${tujuan?.anggota?.length} tercatat: ${tujuan?.anggota?.join(', ')})`"></span>.
                        <button type="button" class="text-brand-700 underline" @click="pilihTujuan(null)">Ganti</button></p>
                    <div class="relative" x-show="!tujuan">
                        <input type="search" id="cari-keluarga" class="input" x-model="q" @input.debounce.300ms="cari()" @keydown.enter.prevent placeholder="Cari nama anggota, No. KK, atau NIK" autocomplete="off">
                        <div class="absolute z-10 mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-lg max-h-64 overflow-auto" x-show="hasilCari.length">
                            <template x-for="o in hasilCari" :key="o.id">
                                <button type="button" class="block w-full px-4 py-2 text-left text-sm hover:bg-slate-50" @click="pilihTujuan(o)"><b x-text="o.teks"></b> <span class="text-slate-500" x-text="o.info"></span></button>
                            </template>
                        </div>
                        <p class="hint mt-1">Bila dikosongkan, keluarganya dikenali dari No. KK dan nama yang sudah tercatat.</p>
                    </div>
                </div>
                @include('admin.sensus._sektor')
                <div class="md:col-span-3">
                    <label class="label">Foto atau PDF Kartu Keluarga</label>
                    <div class="flex flex-wrap gap-2">
                        <label class="btn-primary cursor-pointer" :class="!sektorSiap() && 'opacity-50 pointer-events-none'">Ambil foto
                            <input type="file" accept="image/*" capture="environment" class="hidden" @change="pilihFoto($event)">
                        </label>
                        <label class="btn-light cursor-pointer" :class="!sektorSiap() && 'opacity-50 pointer-events-none'" title="Foto dari galeri, hasil scanner (PDF/JPG), atau KK elektronik (PDF)">Unggah foto / PDF
                            <input type="file" accept="image/*,application/pdf,.pdf" class="hidden" @change="pilihFoto($event)">
                        </label>
                        <select class="input w-auto py-1" x-show="pdf && pdf.jumlah > 1" x-model.number="halaman" @change="muatHalaman()" title="Halaman PDF">
                            <template x-for="n in (pdf ? pdf.jumlah : 0)" :key="n"><option :value="n" x-text="`Halaman ${n}`"></option></template>
                        </select>
                        <button type="button" class="btn-light" x-show="gambar" @click="putar(-90)" title="Putar ke kiri"><i data-lucide="rotate-ccw"></i></button>
                        <button type="button" class="btn-light" x-show="gambar" @click="putar(90)" title="Putar ke kanan"><i data-lucide="rotate-cw"></i></button>
                        <button type="button" class="btn-primary" x-show="gambar" :disabled="sibuk" @click="baca()"><span x-text="sibuk ? 'Membaca…' : 'Baca ulang'"></span></button>
                        <button type="button" class="btn-ghost" @click="isiManual()" x-show="!hasil && sektorSiap()">Isi tanpa foto</button>
                    </div>
                    <p class="hint mt-2 text-amber-700" x-show="!sektorSiap()">Pilih sektor keluarga ini terlebih dahulu.</p>
                    <p class="hint mt-2" x-show="sektorSiap()">Tips: letakkan KK di permukaan datar, cahaya terang tanpa bayangan, seluruh kartu masuk bingkai. Hasil scanner (PDF/JPG, 200–300 dpi) paling akurat; KK elektronik (PDF dari Dukcapil) dibaca langsung tanpa OCR.</p>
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
                    <div class="alert alert-info" x-show="keluarga && !bentrok"><span>KK ini masuk ke keluarga <b x-text="keluarga?.teks"></b>, sekarang tercatat <b x-text="keluarga?.anggota.length"></b> orang. Setelah disimpan, <b x-text="hasil.anggota.filter((a) => a.cek && !a.cek.ada && !a.cek.calon.length).length"></b> orang ditambahkan ke keluarga ini.</span></div>
                    <div class="alert alert-info" x-show="sudahCek && !keluarga"><span>Keluarga ini belum tercatat dan akan dibuat baru. Bila sebenarnya sudah ada, pilih keluarganya di bagian atas.</span></div>
                    <div class="alert alert-danger" x-show="tujuan && bentrok"><span>No. KK ini sudah dipakai keluarga <b x-text="bentrok"></b>, bukan keluarga yang dipilih. Periksa nomornya atau ganti keluarganya.</span></div>
                    <template x-for="c in hasil.catatan"><p class="text-sm text-amber-700"><span x-text="c"></span></p></template>
                    <div class="grid gap-4 md:grid-cols-4">
                        <div>
                            <label class="label">No. KK</label>
                            <input type="text" name="nomor_kk" x-model="hasil.nomor_kk" @change="periksa()" class="input font-mono" maxlength="16" inputmode="numeric">
                            <p class="field-error" x-show="hasil.nomor_kk && hasil.nomor_kk.replace(/\D/g,'').length !== 16">No. KK harus 16 angka.</p>
                        </div>
                        <div class="md:col-span-3">
                            <label class="label">Alamat</label>
                            <input type="text" name="alamat_lengkap" x-model="hasil.alamat" class="input" maxlength="500">
                            <label class="mt-1 flex items-start gap-2 text-sm text-slate-700" x-show="keluarga?.alamat && hasil.alamat && rata(keluarga.alamat) !== rata(hasil.alamat)">
                                <input type="checkbox" name="ganti_alamat" value="1" class="mt-1" x-model="hasil.ganti_alamat">
                                <span>Alamat tercatat: <b x-text="keluarga?.alamat"></b>. Centang untuk menggantinya dengan alamat di atas.</span></label>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head flex items-center justify-between">
                        <h2 class="card-title">Anggota keluarga (<span x-text="hasil.anggota.length"></span>)</h2>
                        <button type="button" class="btn-light btn-sm" @click="tambah()">Tambah baris</button>
                    </div>
                    <div class="table-wrap">
                        <table class="table-base text-sm">
                            <thead><tr>
                                <th class="w-10"><span class="sr-only">Hapus baris</span></th><th>Nama lengkap</th><th>Keterangan</th><th>Hubungan</th><th>NIK</th><th>JK</th><th>Tempat lahir</th><th>Tgl lahir</th><th>Status nikah</th>
                                <th>Pendidikan</th><th>Pekerjaan</th><th>Gol. darah</th><th>Nama ayah</th><th>Nama ibu</th>
                            </tr></thead>
                            <tbody>
                            <template x-for="(a, i) in hasil.anggota" :key="i">
                                <tr class="align-top" :class="tidakTinggal(a) && 'bg-slate-50'">
                                    <td class="px-2"><button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-xl leading-none text-red-600 hover:bg-red-50" @click="hapusBaris(i)" :aria-label="`Hapus baris ${a.nama_lengkap || i + 1}`" title="Hapus baris ini">&times;</button></td>
                                    <td><input type="text" :name="`anggota[${i}][nama_lengkap]`" x-model="a.nama_lengkap" @change="periksa()" class="input py-1 min-w-[11rem]" required>
                                        <input type="hidden" :name="`anggota[${i}][pilihan]`" :value="a.pilihan || ''">
                                        <p class="text-xs text-slate-600 mt-1" x-show="a.cek?.ada" :title="a.cek?.ada?.info">Memperbarui <b x-text="a.cek?.ada?.nama"></b></p>
                                        <template x-if="beda(a).length">
                                            <fieldset class="mt-2 min-w-[17rem] rounded-lg bg-amber-50 p-2 text-xs text-amber-900">
                                                <legend class="sr-only">Isi yang berbeda dari data lama</legend>
                                                <p>Berbeda dari data lama. Centang yang perlu diganti:</p>
                                                <template x-for="k in beda(a)" :key="k">
                                                    <label class="mt-1 flex items-start gap-2"><input type="checkbox" class="mt-0.5" :name="`anggota[${i}][ganti][]`" :value="k" x-model="a.ganti">
                                                        <span><span x-text="label[k]"></span>: <span x-text="tampil(k, a.cek.ada.nilai[k])"></span> menjadi <b x-text="tampil(k, a[k])"></b></span></label>
                                                </template>
                                            </fieldset>
                                        </template>
                                        <p class="text-xs text-slate-600 mt-1" x-show="a.cek && !a.cek.ada && !a.cek.calon.length">Orang baru</p>
                                        <template x-if="a.cek?.calon.length">
                                            <select class="input py-1 mt-1 min-w-[15rem] border-amber-500" aria-label="Orang yang sama?" @change="a.pilihan = $event.target.value; periksa()">
                                                <option value="">Orang yang sama? Pilih</option>
                                                <template x-for="c in a.cek.calon" :key="c.id"><option :value="c.id" x-text="`Perbarui ${c.nama} (${c.info})`"></option></template>
                                                <option value="baru">Bukan, orang baru</option>
                                            </select>
                                        </template>
                                        <button type="button" class="text-xs text-brand-700 underline mt-1" x-show="a.pilihan && a.cek && !a.cek.calon.length" @click="a.pilihan = ''; periksa()">Pilih ulang</button></td>
                                    <td>
                                        @include('admin.sensus._keadaan', ['o' => 'a', 'nama' => ['`anggota[${i}][keadaan]`', '`anggota[${i}][tempat_rantau]`', '`anggota[${i}][sektor_pelayanan]`', '`anggota[${i}][unit_pelayanan]`']])
                                        <p class="text-xs text-amber-700 mt-1" x-show="bedaAgama(a.agama)">Agama di KK: <span x-text="a.agama"></span></p>
                                    </td>
                                    <td><select :name="`anggota[${i}][status_dalam_keluarga]`" x-model="a.status_dalam_keluarga" class="input py-1 min-w-[10rem]"><option value="">—</option>@foreach($pilihan['hubungan'] as $p)<option>{{ $p }}</option>@endforeach</select></td>
                                    <td>
                                        <input type="text" :name="`anggota[${i}][nik]`" x-model="a.nik" @change="periksa()" class="input py-1 font-mono min-w-[10.5rem]" maxlength="16" inputmode="numeric">
                                        <template x-for="m in cekNik(a)"><p class="text-xs text-amber-700 mt-1" x-text="m"></p></template>
                                    </td>
                                    <td><select :name="`anggota[${i}][jenis_kelamin]`" x-model="a.jenis_kelamin" class="input py-1 min-w-[7.5rem]"><option value="">—</option>@foreach($pilihan['jk'] as $p)<option>{{ $p }}</option>@endforeach</select></td>
                                    <td><input type="text" :name="`anggota[${i}][tempat_lahir]`" x-model="a.tempat_lahir" class="input py-1 min-w-[7rem]"></td>
                                    <td><input type="date" :name="`anggota[${i}][tanggal_lahir]`" x-model="a.tanggal_lahir" @change="periksa()" class="input py-1">
                                        <p class="text-xs text-slate-500" x-show="a.dari_nik">diambil dari NIK</p></td>
                                    <td><select :name="`anggota[${i}][status_pernikahan]`" x-model="a.status_pernikahan" class="input py-1 min-w-[9rem]"><option value="">—</option>@foreach($pilihan['nikah'] as $p)<option>{{ $p }}</option>@endforeach</select></td>
                                    <td><select :name="`anggota[${i}][pendidikan_terakhir]`" x-model="a.pendidikan_terakhir" class="input py-1 min-w-[10rem]"><option value="">—</option>@foreach($pilihan['pendidikan'] as $p)<option>{{ $p }}</option>@endforeach</select></td>
                                    <td><input type="text" :name="`anggota[${i}][pekerjaan_utama]`" x-model="a.pekerjaan_utama" class="input py-1 min-w-[9rem]"></td>
                                    <td><select :name="`anggota[${i}][golongan_darah]`" x-model="a.golongan_darah" class="input py-1 min-w-[5rem]"><option value="">—</option>@foreach($pilihan['darah'] as $p)<option>{{ $p }}</option>@endforeach</select></td>
                                    <td><input type="text" :name="`anggota[${i}][nama_ayah]`" x-model="a.nama_ayah" class="input py-1 min-w-[9rem]"></td>
                                    <td><input type="text" :name="`anggota[${i}][nama_ibu]`" x-model="a.nama_ibu" class="input py-1 min-w-[9rem]"></td>
                                </tr>
                            </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body space-y-2 border-t border-slate-100 text-sm" x-show="terhapus || masalahKepala() || hasil.anggota.length">
                        <p x-show="terhapus">Baris <b x-text="terhapus?.baris.nama_lengkap || 'kosong'"></b> dihapus dari tabel. <button type="button" class="text-brand-700 underline" @click="kembalikan()">Kembalikan</button></p>
                        <p class="text-red-700" x-show="masalahKepala() === 'ganda'">Ada lebih dari satu kepala keluarga. Ubah kolom Hubungan sehingga hanya satu orang.</p>
                        <p class="text-amber-800" x-show="masalahKepala() === 'kosong'">Belum ada kepala keluarga yang tinggal di sini, sehingga KK ini tidak terhitung.
                            <button type="button" class="btn-light btn-sm ml-1" @click="jadikanKepala(calonKepala())"><span x-text="`Jadikan ${hasil.anggota[calonKepala()]?.nama_lengkap || 'anggota pertama'} kepala keluarga`"></span></button></p>
                        <p class="text-slate-600"><b x-text="hasil.anggota.filter((a) => !tidakTinggal(a)).length"></b> orang tercatat aktif<span x-show="hasil.anggota.some((a) => tidakTinggal(a))">, <b x-text="hasil.anggota.filter((a) => tidakTinggal(a)).length"></b> tercatat Tidak Aktif (merantau/beda agama) dan tidak masuk hitungan jiwa maupun sentralisasi</span>.</p>
                    </div>
                    <div class="card-body flex flex-wrap items-center justify-between gap-3 border-t border-slate-100">
                        <p class="text-xs text-slate-500">Yang sudah terdaftar (NIK sama, nama dan tanggal lahir sama, atau nama sama di keluarga ini) dilengkapi, bukan digandakan. Isi lama hanya diganti bila dicentang. Yang meragukan ditanyakan di bawah namanya. Data gerejawi (baptis, sidi) dilengkapi kemudian.</p>
                        <button class="btn-primary" :disabled="mengirim || adaRagu() || (tujuan && bentrok) || !hasil.anggota.length || masalahKepala() === 'ganda'"><span x-text="mengirim ? 'Menyimpan…' : 'Simpan ke data anggota'"></span></button>
                    </div>
                </div>
            </div>
        </template>
    </form>
</div>

<script>
    function pindaiKK(awal, tujuan) {
        let layanan = null;
        let dokPdf = null; // di luar state Alpine: objek pdf.js tidak boleh dibungkus Proxy
        const kosong = () => ({ nama_lengkap: '', nik: '', jenis_kelamin: '', tempat_lahir: '', tanggal_lahir: '', status_dalam_keluarga: '', status_pernikahan: '', pendidikan_terakhir: '', pekerjaan_utama: '', golongan_darah: '', nama_ayah: '', nama_ibu: '', pilihan: '', ganti: [], cek: null, dari_nik: false, agama: '', keadaan: 'tinggal', tempat_rantau: '', sektor_lain: '', unit_lain: '' });
        const bedaAgama = (agama) => !!agama && !/kristen|protestan/i.test(agama);

        return {
            ...window.pilihSektor(awal || tujuan),
            tujuan, keluarga: null, bentrok: null, sudahCek: false, q: '', hasilCari: [],
            bedaAgama,
            label: @js(collect(\App\Support\KolomSensus::KOLOM)->map(fn ($k) => $k[0])),
            rata: (v) => String(v ?? '').toLowerCase().replace(/[^\p{L}\p{N}]/gu, ''),
            tampil: (k, v) => (k.startsWith('tanggal_') ? String(v || '').slice(0, 10).split('-').reverse().join('-') : String(v ?? '')),
            /** Kolom yang sudah terisi di data lama dan isinya lain di KK ini. */
            beda(a) {
                const lama = a.cek?.ada?.nilai;
                if (!lama) return [];
                const potong = (k, v) => (k.startsWith('tanggal_') ? String(v || '').slice(0, 10) : v);
                return Object.keys(this.label).filter((k) => a[k] && lama[k] && this.rata(potong(k, lama[k])) !== this.rata(potong(k, a[k]))
                    && !(k === 'status_dalam_keluarga' && [a[k], lama[k]].includes('Kepala Keluarga')));
            },
            // Isian yang dikembalikan server memakai nama kolom sektor_pelayanan/unit_pelayanan per orang.
            hasil: awal ? { catatan: [], ...awal, anggota: awal.anggota.map((a) => ({ ...kosong(), ...a, sektor_lain: a.sektor_pelayanan || '', unit_lain: a.unit_pelayanan || '' })) } : null,
            terhapus: null,
            gambar: null, sudut: 0, sibuk: false, mengirim: false, status: '', galat: false,
            pdf: null, halaman: 1, teksPdf: null,

            /** Keluarga yang dilengkapi: sektornya dipakai, dan pencocokan diulang. */
            pilihTujuan(o) {
                this.tujuan = o; this.q = ''; this.hasilCari = [];
                if (o?.sektor) this.aturSektor({ sektor: o.sektor, unit: o.unit });
                if (this.hasil) this.periksa();
            },
            async cari() {
                const jemaat = this.$root.querySelector('[name=jemaat_id]')?.value;
                if (this.q.trim().length < 2 || !jemaat) { this.hasilCari = []; return; }
                const url = new URL(@js(route('admin.sensus.ktp.cari')), location.href);
                url.searchParams.set('jemaat_id', jemaat); url.searchParams.set('q', this.q.trim());
                this.hasilCari = await fetch(url, { headers: { Accept: 'application/json' } }).then((r) => r.json()).catch(() => []);
            },
            urutCek: 0,
            init() { if (this.hasil) this.periksa(); },
            /** Tanyakan ke server siapa yang sudah terdaftar. Tanpa sinyal dilewati: server memeriksa lagi saat menyimpan. */
            async periksa() {
                const urut = ++this.urutCek;
                const jemaat = this.$root.querySelector('[name=jemaat_id]')?.value;
                const baris = this.hasil.anggota;
                if (!jemaat || !baris.length) return;
                const kolom = ['nama_lengkap', 'nik', 'tanggal_lahir', 'jenis_kelamin', 'pilihan'];
                const isi = new FormData();
                isi.append('jemaat_id', jemaat);
                isi.append('nomor_kk', this.hasil.nomor_kk || '');
                isi.append('keluarga_id', this.tujuan?.id || '');
                baris.forEach((a, i) => kolom.forEach((k) => isi.append(`anggota[${i}][${k}]`, a[k] || '')));
                const r = await fetch(@js(route('admin.sensus.pindai.cocok')), {
                    method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.$root.querySelector('[name=_token]').value },
                    body: isi,
                }).then((x) => (x.ok ? x.json() : null)).catch(() => null);
                if (urut !== this.urutCek) return; // sudah ada pemeriksaan yang lebih baru
                baris.forEach((a, i) => { a.cek = r ? r.baris[i] : null; });
                this.keluarga = r?.keluarga || null; this.bentrok = r?.bentrok || null; this.sudahCek = !!r && baris.some((a) => a.nama_lengkap.trim());
            },
            adaRagu() { return this.hasil.anggota.some((a) => a.cek?.calon.length); },

            pilihFoto(e) {
                const berkas = e.target.files[0];
                e.target.value = '';
                if (!berkas) return;
                this.pdf = null; this.teksPdf = null;
                if (berkas.type === 'application/pdf' || /\.pdf$/i.test(berkas.name)) return this.bukaPdf(berkas);
                const img = new Image();
                img.onload = () => { this.gambar = img; this.sudut = 0; this.gambarKanvas(); this.baca(); };
                img.onerror = () => { this.status = 'Berkas bukan gambar yang dapat dibaca.'; this.galat = true; };
                img.src = URL.createObjectURL(berkas);
            },

            /** PDF: hasil scanner dirender lalu di-OCR; PDF digital dibaca langsung dari teksnya. */
            async bukaPdf(berkas) {
                this.sibuk = true; this.galat = false; this.status = 'Membuka PDF…';
                try {
                    const r = await window.PindaiKK.bukaPdf(berkas);
                    dokPdf = r.dok;
                    this.pdf = { jumlah: r.jumlah };
                    this.halaman = 1;
                } catch (e) {
                    console.error(e);
                    this.status = 'PDF tidak dapat dibuka (rusak, dikunci kata sandi, atau koneksi internet terputus).';
                    this.galat = true; this.sibuk = false;
                    return;
                }
                this.sibuk = false;
                // Halaman pertama bukan KK (mis. surat pengantar): cari otomatis di halaman berikutnya (maks. 5).
                for (let n = 1; n <= Math.min(this.pdf.jumlah, 5); n++) {
                    this.halaman = n;
                    if (await this.muatHalaman()) return;
                }
                if (this.pdf.jumlah > 1) this.status = `Tabel KK tidak ditemukan di ${Math.min(this.pdf.jumlah, 5)} halaman pertama. Pilih halaman di daftar, atau isi manual.`;
            },
            async muatHalaman() {
                if (!this.pdf) return;
                this.sibuk = true; this.status = `Menyiapkan halaman ${this.halaman} dari ${this.pdf.jumlah}…`;
                try {
                    const { kanvas, teks } = await window.PindaiKK.halamanPdf(dokPdf, this.halaman, 3000);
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

            gambarKanvas() { this.lukis(this.$refs.pratinjau, 2400); },

            /**
             * Gambar foto ke kanvas: diputar, lalu sisi terpanjang dijadikan ± panjang px
             * (foto kecil diperbesar maks. 2×: huruf kecil di KK lebih mudah dibaca).
             */
            lukis(kanvas, panjang) {
                const img = this.gambar;
                const lebar = img.naturalWidth || img.width, tinggi = img.naturalHeight || img.height;
                const skala = Math.min(2, panjang / Math.max(lebar, tinggi));
                const w = Math.round(lebar * skala), h = Math.round(tinggi * skala);
                const tegak = this.sudut % 180 !== 0;
                kanvas.width = tegak ? h : w; kanvas.height = tegak ? w : h;
                const ctx = kanvas.getContext('2d');
                ctx.imageSmoothingQuality = 'high';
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
                if (!this.gambar || this.sibuk) return false;
                let ketemu = false;
                this.sibuk = true; this.galat = false;
                try {
                    const mulai = performance.now();
                    let data = null, langsung = false;
                    // KK elektronik (PDF digital): teks dibaca langsung, tanpa OCR.
                    if (this.teksPdf && this.sudut === 0) {
                        data = window.PindaiKK.urai(this.teksPdf);
                        langsung = data.anggota.length > 0;
                        if (!langsung) data = null;
                    }
                    if (!data) {
                    const svc = await this.siapkanOcr();
                    this.status = 'Membaca kartu keluarga…';
                    const res = await svc.recognize(this.$refs.pratinjau, { flatten: true, noCache: true });
                    data = window.PindaiKK.urai(res.results || []);
                    // Ada NIK janggal / tabel tak terbaca: baca sekali lagi di skala lain, ambil yang saling cocok.
                    if (window.PindaiKK.perluBacaUlang(data)) {
                        this.status = 'Memeriksa ulang angka yang meragukan…';
                        const kanvas2 = document.createElement('canvas');
                        this.lukis(kanvas2, this.pdf ? 3000 : 1800);
                        const res2 = await svc.recognize(kanvas2, { flatten: true, noCache: true });
                        data = window.PindaiKK.gabungkanHasil(data, window.PindaiKK.urai(res2.results || []));
                    }
                    }
                    this.terhapus = null;
                    this.hasil = { ...data, anggota: data.anggota.length ? data.anggota.map((a) => ({ ...kosong(), ...a, keadaan: bedaAgama(a.agama) ? 'beda_agama' : 'tinggal' })) : [kosong()] };
                    this.periksa();
                    const detik = ((performance.now() - mulai) / 1000).toFixed(1);
                    this.status = data.anggota.length
                        ? `Terbaca ${data.anggota.length} anggota dalam ${detik} detik${langsung ? ' (langsung dari teks PDF, tanpa OCR)' : ''}. Periksa tabel di bawah, lalu simpan.`
                        : 'Tabel anggota tidak terbaca. Coba putar foto, foto ulang lebih dekat, atau isi manual.';
                    this.galat = !data.anggota.length;
                    ketemu = data.anggota.length > 0;
                } catch (e) {
                    console.error(e);
                    this.status = 'Pembaca teks gagal dimuat (periksa koneksi internet), atau peramban terlalu lama. Anda tetap dapat mengisi manual.';
                    this.galat = true;
                    if (!this.hasil) this.isiManual();
                } finally {
                    this.sibuk = false;
                    this.$nextTick(() => window.lucide && lucide.createIcons());
                }
                return ketemu;
            },

            isiManual() { this.terhapus = null; this.hasil = { nomor_kk: '', alamat: '', catatan: [], anggota: [kosong()] }; this.$nextTick(() => window.lucide && lucide.createIcons()); },
            tambah() { this.hasil.anggota.push(kosong()); this.$nextTick(() => window.lucide && lucide.createIcons()); },

            hapusBaris(i) { this.terhapus = { i, baris: this.hasil.anggota.splice(i, 1)[0] }; this.periksa(); },
            kembalikan() { this.hasil.anggota.splice(this.terhapus.i, 0, this.terhapus.baris); this.terhapus = null; this.periksa(); },

            tidakTinggal(a) { return a.keadaan === 'merantau' || a.keadaan === 'beda_agama'; },
            /** Satu KK satu kepala keluarga yang aktif: '' bila benar, 'ganda', atau 'kosong'. */
            masalahKepala() {
                const aktif = this.hasil.anggota.filter((a) => !this.tidakTinggal(a));
                const n = aktif.filter((a) => a.status_dalam_keluarga === 'Kepala Keluarga').length;
                return n > 1 ? 'ganda' : (aktif.length && !n ? 'kosong' : '');
            },
            /** Istri yang tinggal di sini, atau anggota tertua. */
            calonKepala() {
                const aktif = this.hasil.anggota.map((a, i) => ({ a, i })).filter((o) => !this.tidakTinggal(o.a));
                const istri = aktif.find((o) => o.a.status_dalam_keluarga === 'Istri');
                return (istri || aktif.sort((x, y) => (x.a.tanggal_lahir || '9999').localeCompare(y.a.tanggal_lahir || '9999'))[0] || { i: 0 }).i;
            },
            jadikanKepala(i) {
                this.hasil.anggota.forEach((a, n) => {
                    if (n === i) a.status_dalam_keluarga = 'Kepala Keluarga';
                    else if (a.status_dalam_keluarga === 'Kepala Keluarga') a.status_dalam_keluarga = 'Famili Lain';
                });
            },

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
