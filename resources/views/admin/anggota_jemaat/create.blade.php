@extends('layouts.app')

@section('title', 'Pendaftaran Anggota Baru')

@section('content')
<link href="{{ asset('aset/css/select2-4.1.0.min.css') }}" rel="stylesheet" />

<div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="page-title">Formulir Registrasi Anggota Baru</h2>
        <p class="text-xs text-slate-600 mt-1">Sistem Pendaftaran Buku Induk Anggota Jemaat & Kartu Keluarga (KK).</p>
    </div>
    <a href="{{ route('admin.anggota-jemaat.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center mt-3 md:mt-0">
        Kembali ke Indeks
    </a>
</div>

{{-- PENAMBAHAN CLASS OFFLINE-READY --}}
<form action="{{ route('admin.anggota-jemaat.store') }}" method="POST" enctype="multipart/form-data" class="offline-ready" data-draf="anggota-baru">
    @csrf
    <div class="space-y-6 max-w-6xl mx-auto">
        @if(session('mungkinSama'))
            <div class="alert alert-warning"><div>
                <p>Mungkin sudah terdaftar:
                    @foreach(session('mungkinSama') as $id => $nama)<a href="{{ route('admin.anggota-jemaat.show', $id) }}" target="_blank" class="font-semibold underline">{{ $nama }}</a>{{ $loop->last ? '.' : ', ' }}@endforeach
                </p>
                <label class="mt-1 flex items-center gap-2"><input type="checkbox" name="bukan_sama" value="1"> Ini orang yang berbeda, tetap daftarkan</label>
            </div></div>
        @endif
        
        {{-- SECTION 1: DATA PRIBADI --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="card-title border-b border-slate-300 pb-2 mb-4">I. Identitas Diri & Demografi</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                    <label class="label">Nama Lengkap (Sesuai KTP) <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required class="input w-full">
                </div>
                <div>
                    <label class="label">Nomor Induk Kependudukan (NIK)</label>
                    <input type="text" name="nik" value="{{ old('nik') }}" class="input w-full font-mono">
                </div>
                <div>
                    <label class="label">Nomor Register Buku Induk Jemaat</label>
                    <input type="text" name="nomor_buku_induk" value="{{ old('nomor_buku_induk') }}" class="input w-full font-mono">
                </div>
                
                <div>
                    <label class="label">Tempat Kelahiran</label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" class="input w-full">
                </div>
                <div>
                    <label class="label">Tanggal Kelahiran</label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" class="input w-full">
                </div>
                
                <div>
                    <label class="label">Jenis Kelamin Sipil <span class="text-red-600">*</span></label>
                    <select name="jenis_kelamin" required class="input w-full">
                        <option value="Laki-laki" {{ old('jenis_kelamin') == 'Laki-laki' ? 'selected' : '' }}>Laki-Laki</option>
                        <option value="Perempuan" {{ old('jenis_kelamin') == 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="label">Golongan Darah</label>
                    <select name="golongan_darah" class="input w-full">
                        <option value="-">- Kosong / Bebas -</option>
                        @foreach(['A','B','AB','O'] as $g)
                            <option value="{{ $g }}" {{ old('golongan_darah') == $g ? 'selected' : '' }}>Tipe {{ $g }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label">Status Disabilitas Fisik/Mental</label>
                    <select name="disabilitas" class="input w-full">
                        @foreach(['Tidak Ada','Tuna Netra','Tuna Daksa','Tuna Rungu/Wicara','Lainnya'] as $d)
                            <option value="{{ $d }}" {{ old('disabilitas') == $d ? 'selected' : '' }}>{{ $d }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label">Status Perkawinan Sipil/Gereja</label>
                    <select name="status_pernikahan" class="input w-full">
                        @foreach(['Belum Menikah','Menikah','Cerai Hidup','Cerai Mati'] as $s)
                            <option value="{{ $s }}" {{ old('status_pernikahan') == $s ? 'selected' : '' }}>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- FIX: TAMBAHAN PENDIDIKAN TERAKHIR --}}
                <div>
                    <label class="label">Pendidikan Terakhir</label>
                    <select name="pendidikan_terakhir" class="input w-full">
                        <option value="">Pilih</option>
                        @foreach(['Tidak/Belum Sekolah', 'SD/Sederajat', 'SMP/Sederajat', 'SMA/Sederajat', 'Diploma (D1-D3)', 'Sarjana (S1)', 'Magister (S2)', 'Doktor (S3)'] as $p)
                            <option value="{{ $p }}" {{ old('pendidikan_terakhir') == $p ? 'selected' : '' }}>{{ $p }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label">No. Telepon / Ponsel Aktif</label>
                    <input type="text" name="telepon" value="{{ old('telepon') }}" class="input w-full font-mono">
                </div>
                
                <div class="md:col-span-2">
                    <label class="label">Alamat Lengkap / Domisili Domestik</label>
                    <textarea name="alamat_lengkap" rows="2" class="input w-full">{{ $prefillData['alamat_lengkap'] ?? old('alamat_lengkap') }}</textarea>
                </div>
            </div>
        </div>

        {{-- SECTION 2: KEANGGOTAAN GEREJA --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="card-title border-b border-slate-300 pb-2 mb-4">II. Administrasi Organisasi Jemaat</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                    <label class="label">Instansi Jemaat <span class="text-red-600">*</span></label>
                    <select name="jemaat_id" required class="input w-full">
                        <option value="">Validasi Pilihan Jemaat</option>
                        @foreach ($jemaatOptions as $id => $nama)
                            <option value="{{ $id }}" {{ (old('jemaat_id', $prefillData['jemaat_id'] ?? '')) == $id ? 'selected' : '' }}>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-data="{ status: @js(old('status_keanggotaan', 'Aktif')) }">
                    <label class="label">Status Keanggotaan Aktif <span class="text-red-600">*</span></label>
                    <select name="status_keanggotaan" required class="input w-full" x-model="status">
                        <option value="Aktif">Aktif Mengikuti</option>
                        <option value="Tidak Aktif">Pasif / Tidak Aktif</option>
                        <option value="Pindah">Pindah Wilayah</option>
                        <option value="Keluar">Keluar (Pindah Gereja/Agama Lain)</option>
                        <option value="Meninggal">Meninggal Dunia</option>
                    </select>
                    @include('admin.anggota_jemaat._alasan', ['anggota' => null])
                    <div x-show="status === 'Meninggal'" x-cloak class="grid grid-cols-2 gap-2 mt-2">
                        <div><label class="label">Tanggal meninggal</label><input type="date" name="tanggal_meninggal" value="{{ old('tanggal_meninggal') }}" class="input w-full" max="{{ now()->toDateString() }}">@error('tanggal_meninggal')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div><label class="label">Tempat pemakaman</label><input type="text" name="tempat_pemakaman" value="{{ old('tempat_pemakaman') }}" class="input w-full" maxlength="150"></div>
                    </div>
                </div>

                @include('admin.anggota_jemaat._kategori', ['anggota' => null])

                <div class="bg-brand-50 border border-brand-200 px-3 py-2 rounded-lg">
                    <label class="label text-brand-900">Nomor Registrasi Kartu Keluarga (KK)</label>
                    <input type="text" name="nomor_kk" value="{{ old('nomor_kk', $prefillData['nomor_kk'] ?? '') }}" class="input w-full font-mono">
                </div>

                <div>
                    <label class="label">Sektor Wilayah Pelayanan</label>
                    @php
                        $jemaatSektor = old('jemaat_id', $prefillData['jemaat_id'] ?? (count($jemaatOptions) === 1 ? array_key_first($jemaatOptions instanceof \Illuminate\Support\Collection ? $jemaatOptions->all() : (array) $jemaatOptions) : null));
                        $baku = \App\Models\SektorUnit::pilihan($jemaatSektor ? (int) $jemaatSektor : null);
                    @endphp
                    <input type="text" name="sektor_pelayanan" list="daftar-sektor" value="{{ old('sektor_pelayanan', $prefillData['sektor_pelayanan'] ?? '') }}" class="input w-full">
                    <datalist id="daftar-sektor">@foreach($baku['sektor'] as $n)<option value="{{ $n }}">@endforeach</datalist>
                </div>
                <div>
                    <label class="label">Unit Pembinaan Khusus</label>
                    <input type="text" name="unit_pelayanan" list="daftar-unit" value="{{ old('unit_pelayanan', $prefillData['unit_pelayanan'] ?? '') }}" class="input w-full">
                    <datalist id="daftar-unit">@foreach($baku['unit'] as $n)<option value="{{ $n }}">@endforeach</datalist>
                </div>

                <div class="lg:col-span-3 border-t border-slate-200 pt-4 mt-2">
                    <h5 class="text-[13px] font-medium text-slate-700 mb-4">Baptis &amp; Sidi (Opsional)</h5>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="label">Tgl Baptis Air</label>
                            <input type="date" name="tanggal_baptis" value="{{ old('tanggal_baptis') }}" class="input w-full">
                        </div>
                        <div>
                            <label class="label">Lokasi Baptis</label>
                            <input type="text" name="tempat_baptis" value="{{ old('tempat_baptis') }}" class="input w-full">
                        </div>
                        <div>
                            <label class="label">Tgl Peneguhan Sidi</label>
                            <input type="date" name="tanggal_sidi" value="{{ old('tanggal_sidi') }}" class="input w-full">
                        </div>
                        <div>
                            <label class="label">Lokasi Sidi</label>
                            <input type="text" name="tempat_sidi" value="{{ old('tempat_sidi') }}" class="input w-full">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 3: HUBUNGAN KELUARGA --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="card-title border-b border-slate-300 pb-2 mb-4">III. Struktur Silsilah & Kartu Keluarga</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-slate-50 p-4 border border-slate-200 rounded-lg">
                    <label class="label">Tautan Data Biologis Ayah</label>
                    <select name="ayah_id" id="select-ayah" class="input w-full"></select>
                    <input type="text" name="nama_ayah" class="input w-full mt-3" placeholder="Atau ketik nama ayah secara manual jika tidak terdata...">
                </div>
                <div class="bg-slate-50 p-4 border border-slate-200 rounded-lg">
                    <label class="label">Tautan Data Biologis Ibu</label>
                    <select name="ibu_id" id="select-ibu" class="input w-full"></select>
                    <input type="text" name="nama_ibu" class="input w-full mt-3" placeholder="Atau ketik nama ibu secara manual jika tidak terdata...">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Kedudukan & Status Dalam Kartu Keluarga (KK) <span class="text-red-600">*</span></label>
                    <select name="status_dalam_keluarga" required class="input">
                        @foreach(['Kepala Keluarga','Istri','Anak','Famili Lain'] as $s)
                            <option value="{{ $s }}" {{ old('status_dalam_keluarga') == $s ? 'selected' : '' }}>{{ strtoupper($s) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- SECTION 4: ANALISIS RENSTRA --}}
        <div class="bg-slate-100 border border-slate-300 p-5 rounded-lg shadow-sm">
            <h4 class="card-title border-b border-slate-300 pb-2 mb-4">IV. Analisis Kesejahteraan & Kapabilitas Digital (Renstra)</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div>
                    <label class="label">Status Konstruksi Rumah</label>
                    <select name="kondisi_rumah" class="input w-full">
                        <option value="Permanen">Bangunan Permanen</option>
                        <option value="Semi-Permanen">Semi-Permanen (Papan/Beton)</option>
                        <option value="Darurat/Kayu">Darurat / Non-Permanen</option>
                    </select>
                </div>
                <div>
                    <label class="label">Legalitas Kepemilikan Rumah</label>
                    <select name="status_kepemilikan_rumah" class="input w-full">
                        <option value="Milik Sendiri">Aset Hak Milik Sendiri</option>
                        <option value="Sewa">Sewa / Kontrak Berkala</option>
                        <option value="Menumpang">Menumpang Pada Kerabat</option>
                        <option value="Dinas">Fasilitas Dinas / Negara</option>
                    </select>
                </div>
                <div>
                    <label class="label">Estimasi Pengeluaran Rutin</label>
                    <select name="rentang_pengeluaran" class="input w-full">
                        <option value="< 1jt">Dibawah Rp 1.000.000</option>
                        <option value="1jt - 3jt">Rp 1.000.000 - Rp 3.000.000</option>
                        <option value="> 3jt">Diatas Rp 3.000.000</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div>
                    <label class="label">Pekerjaan / Mata Pencaharian</label>
                    <input type="text" name="pekerjaan_utama" value="{{ old('pekerjaan_utama') }}" placeholder="Cth: PNS, Petani, Nelayan..." class="input w-full">
                </div>
                <div>
                    <label class="label">Kepemilikan Perangkat Cerdas (Smartphone)</label>
                    <select name="punya_smartphone" class="input w-full">
                        <option value="0">Tidak Memiliki Perangkat</option>
                        <option value="1">Ya, Memiliki Perangkat</option>
                    </select>
                </div>
                <div>
                    <label class="label">Akses Jaringan Internet Domestik</label>
                    <select name="akses_internet" class="input w-full">
                        <option value="0">Tidak Terjangkau Sinyal / Akses</option>
                        <option value="1">Ya, Tersedia Akses Konstan</option>
                    </select>
                </div>
            </div>

            {{-- Aset Ekonomi --}}
            <div class="mt-4 p-4 bg-white border border-slate-300 rounded-lg">
                <label class="label border-b border-slate-100 pb-2">Potensi Ekonomi Produktif & Aset Alam</label>
                <div class="flex flex-wrap gap-4">
                    @foreach(['Perkebunan', 'Peternakan', 'Perikanan', 'Kehutanan', 'Usaha Mikro', 'Transportasi'] as $aset)
                    <label class="inline-flex items-center cursor-pointer p-2 bg-slate-50 border border-slate-200 rounded-lg hover:bg-slate-100 transition">
                        <input type="checkbox" name="aset_ekonomi[]" value="{{ $aset }}" class="rounded-lg border-slate-400 text-slate-800 focus:ring-slate-800 h-4 w-4">
                        <span class="ml-2 text-sm font-medium text-slate-700">{{ $aset }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Tombol Eksekusi Multi-Form --}}
        <div class="flex justify-end pt-4 pb-10 gap-3">
            <button type="submit" name="save_and_add_another" value="1" class="btn-light">
                Simpan & Tambah Keluarga
            </button>
            <button type="submit" class="btn-primary">
                Daftarkan Ke Pangkalan Data
            </button>
        </div>

    </div>
</form>

{{-- SCRIPTS SELECT2 --}}
@push('scripts')
<script src="{{ asset('aset/js/jquery-3.6.0.min.js') }}"></script>
<script src="{{ asset('aset/js/select2-4.1.0.min.js') }}"></script>
<script>
    $(document).ready(function() {
        function initSelect2(id) {
            $(id).select2({
                width: '100%',
                placeholder: 'Pencarian Biodata Pangkalan Data',
                ajax: {
                    url: "{{ route('admin.anggota-jemaat.search') }}",
                    dataType: 'json',
                    delay: 350,
                    data: function (params) { return { q: params.term }; },
                    processResults: function (data) { return { results: data }; },
                    cache: true
                }
            });
        }
        initSelect2('#select-ayah');
        initSelect2('#select-ibu');
    });
</script>
@endpush
@push('styles')
<style>
    .select2-container .select2-selection--single { height: 42px !important; border-color: #d1d5db !important; border-radius: 0.25rem !important; display: flex; align-items: center; background-color: #f9fafb;}
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px !important; }
</style>
@endpush
@endsection