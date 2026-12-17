@extends('layouts.app')

@section('title', 'Pembaruan Buku Induk Anggota')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Modifikasi Buku Induk Anggota</h2>
        <p class="text-xs text-slate-600 mt-1">Pembaruan data registrasi atas nama: <strong class="text-slate-900">{{ $anggotaJemaat->nama_lengkap }}</strong></p>
    </div>
    <a href="{{ route('admin.anggota-jemaat.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center mt-3 md:mt-0">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

{{-- Helper PHP untuk memastikan format tanggal selalu Y-m-d untuk input HTML --}}
@php
    if (! function_exists('formatTanggalInput')) {
        function formatTanggalInput($tanggal) {
            if (!$tanggal || $tanggal == '0000-00-00') return '';
            try {
                return \Carbon\Carbon::parse($tanggal)->format('Y-m-d');
            } catch (\Exception $e) {
                return '';
            }
        }
    }
@endphp

<form action="{{ route('admin.anggota-jemaat.update', $anggotaJemaat->id) }}" method="POST" enctype="multipart/form-data" class="offline-ready">
    @csrf
    @method('PUT')
    <div class="space-y-6 max-w-6xl mx-auto">
        
        {{-- SECTION 1: DATA PRIBADI --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Identitas Diri & Demografi</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                    <label class="label">Nama Lengkap (Sesuai KTP) <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $anggotaJemaat->nama_lengkap) }}" required class="input w-full bg-slate-50">
                </div>
                <div>
                    <label class="label">Nomor Induk Kependudukan (NIK)</label>
                    <input type="text" name="nik" value="{{ old('nik', $anggotaJemaat->nik) }}" class="input w-full font-mono">
                </div>
                <div>
                    <label class="label">Nomor Register Buku Induk Jemaat</label>
                    <input type="text" name="nomor_buku_induk" value="{{ old('nomor_buku_induk', $anggotaJemaat->nomor_buku_induk) }}" class="input w-full font-mono">
                </div>
                
                <div>
                    <label class="label">Tempat Kelahiran</label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $anggotaJemaat->tempat_lahir) }}" class="input w-full">
                </div>
                
                {{-- FIX TANGGAL LAHIR --}}
                <div>
                    <label class="label">Tanggal Kelahiran</label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', formatTanggalInput($anggotaJemaat->tanggal_lahir)) }}" class="input w-full">
                </div>
                
                <div>
                    <label class="label">Jenis Kelamin Sipil <span class="text-red-600">*</span></label>
                    <select name="jenis_kelamin" required class="input w-full">
                        <option value="Laki-laki" {{ old('jenis_kelamin', $anggotaJemaat->jenis_kelamin) == 'Laki-laki' ? 'selected' : '' }}>Laki-Laki</option>
                        <option value="Perempuan" {{ old('jenis_kelamin', $anggotaJemaat->jenis_kelamin) == 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="label">Golongan Darah</label>
                    <select name="golongan_darah" class="input w-full">
                        <option value="-">- Kosong / Bebas -</option>
                        @foreach(['A','B','AB','O'] as $g)
                            <option value="{{ $g }}" {{ old('golongan_darah', $anggotaJemaat->golongan_darah) == $g ? 'selected' : '' }}>Tipe {{ $g }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label">Status Disabilitas Fisik/Mental</label>
                    <select name="disabilitas" class="input w-full">
                        @foreach(['Tidak Ada','Tuna Netra','Tuna Daksa','Tuna Rungu/Wicara','Lainnya'] as $d)
                            <option value="{{ $d }}" {{ old('disabilitas', $anggotaJemaat->disabilitas) == $d ? 'selected' : '' }}>{{ $d }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label">Status Perkawinan Sipil/Gereja</label>
                    <select name="status_pernikahan" class="input w-full">
                        @foreach(['Belum Menikah','Menikah','Cerai Hidup','Cerai Mati'] as $s)
                            <option value="{{ $s }}" {{ old('status_pernikahan', $anggotaJemaat->status_pernikahan) == $s ? 'selected' : '' }}>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- FIX: TAMBAHAN PENDIDIKAN TERAKHIR --}}
                <div>
                    <label class="label">Pendidikan Terakhir</label>
                    <select name="pendidikan_terakhir" class="input w-full">
                        <option value="">-- Pilih --</option>
                        @foreach(['Tidak/Belum Sekolah', 'SD/Sederajat', 'SMP/Sederajat', 'SMA/Sederajat', 'Diploma (D1-D3)', 'Sarjana (S1)', 'Magister (S2)', 'Doktor (S3)'] as $p)
                            <option value="{{ $p }}" {{ old('pendidikan_terakhir', $anggotaJemaat->pendidikan_terakhir) == $p ? 'selected' : '' }}>{{ $p }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label">No. Telepon / Ponsel Aktif</label>
                    <input type="text" name="telepon" value="{{ old('telepon', $anggotaJemaat->telepon) }}" class="input w-full font-mono">
                </div>
                
                <div class="md:col-span-2">
                    <label class="label">Alamat Lengkap / Domisili Domestik</label>
                    <textarea name="alamat_lengkap" rows="2" class="input w-full bg-slate-50">{{ old('alamat_lengkap', $anggotaJemaat->alamat_lengkap) }}</textarea>
                </div>
            </div>
        </div>

        {{-- SECTION 2: KEANGGOTAAN GEREJA --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">II. Administrasi Organisasi Jemaat</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                    <label class="label">Instansi Jemaat Terdaftar <span class="text-red-600">*</span></label>
                    <select name="jemaat_id" class="w-full border border-slate-300 rounded-lg text-sm shadow-sm font-bold {{ !Auth::user()->hasRole('Super Admin') ? 'bg-slate-100 text-slate-500 cursor-not-allowed pointer-events-none' : 'bg-white focus:ring-brand-800 focus:border-brand-800' }}" {{ !Auth::user()->hasRole('Super Admin') ? 'readonly tabindex="-1"' : '' }}>
                        @foreach ($jemaatOptions as $id => $nama)
                            <option value="{{ $id }}" {{ $anggotaJemaat->jemaat_id == $id ? 'selected' : '' }}>{{ $nama }}</option>
                        @endforeach
                    </select>
                    @if(!Auth::user()->hasRole('Super Admin')) <input type="hidden" name="jemaat_id" value="{{ $anggotaJemaat->jemaat_id }}"> @endif
                </div>

                <div x-data="{ status: @js(old('status_keanggotaan', $anggotaJemaat->status_keanggotaan)) }">
                    <label class="label">Status Keanggotaan Aktif <span class="text-red-600">*</span></label>
                    <select name="status_keanggotaan" required class="input w-full" x-model="status">
                        <option value="Aktif" {{ $anggotaJemaat->status_keanggotaan == 'Aktif' ? 'selected' : '' }}>Aktif Mengikuti</option>
                        <option value="Tidak Aktif" {{ $anggotaJemaat->status_keanggotaan == 'Tidak Aktif' ? 'selected' : '' }}>Pasif / Tidak Aktif</option>
                        <option value="Pindah" {{ $anggotaJemaat->status_keanggotaan == 'Pindah' ? 'selected' : '' }}>Pindah Wilayah</option>
                        <option value="Keluar" {{ $anggotaJemaat->status_keanggotaan == 'Keluar' ? 'selected' : '' }}>Keluar (Pindah Gereja/Agama Lain)</option>
                        <option value="Meninggal" {{ $anggotaJemaat->status_keanggotaan == 'Meninggal' ? 'selected' : '' }}>Meninggal Dunia</option>
                    </select>
                    @if(\Illuminate\Support\Facades\Schema::hasColumn('anggota_jemaat', 'tanggal_pernyataan_keluar'))
                    <div x-show="status === 'Keluar'" x-cloak class="mt-2">
                        <div class="grid grid-cols-2 gap-2">
                            <div><label class="label">Tanggal pernyataan tertulis</label><input type="date" name="tanggal_pernyataan_keluar" value="{{ old('tanggal_pernyataan_keluar', $anggotaJemaat->tanggal_pernyataan_keluar ? \Illuminate\Support\Carbon::parse($anggotaJemaat->tanggal_pernyataan_keluar)->toDateString() : null) }}" class="input w-full" max="{{ now()->toDateString() }}">@error('tanggal_pernyataan_keluar')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div><label class="label">Diumumkan dalam Ibadah Minggu</label><input type="date" name="tanggal_diumumkan_keluar" value="{{ old('tanggal_diumumkan_keluar', $anggotaJemaat->tanggal_diumumkan_keluar ? \Illuminate\Support\Carbon::parse($anggotaJemaat->tanggal_diumumkan_keluar)->toDateString() : null) }}" class="input w-full" max="{{ now()->toDateString() }}">@error('tanggal_diumumkan_keluar')<p class="field-error">{{ $message }}</p>@enderror</div>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">PP No. 1 Pasal 2 ayat 2b dan Pasal 3 ayat 5. Pindah ke gereja seazas dengan surat? Terbitkan Surat Atestasi lewat menu Pindah &amp; Atestasi.</p>
                    </div>
                    @endif
                    <div x-show="status === 'Meninggal'" x-cloak class="grid grid-cols-2 gap-2 mt-2">
                        <div><label class="label">Tanggal meninggal</label><input type="date" name="tanggal_meninggal" value="{{ old('tanggal_meninggal', $anggotaJemaat->tanggal_meninggal ? \Illuminate\Support\Carbon::parse($anggotaJemaat->tanggal_meninggal)->toDateString() : null) }}" class="input w-full" max="{{ now()->toDateString() }}">@error('tanggal_meninggal')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div><label class="label">Tempat pemakaman</label><input type="text" name="tempat_pemakaman" value="{{ old('tempat_pemakaman', $anggotaJemaat->tempat_pemakaman) }}" class="input w-full" maxlength="150"></div>
                    </div>
                </div>

                @include('admin.anggota_jemaat._kategori', ['anggota' => $anggotaJemaat])

                <div class="bg-brand-50 border border-brand-200 px-3 py-2 rounded-lg">
                    <label class="label text-brand-900">Nomor Registrasi Kartu Keluarga (KK)</label>
                    <input type="text" name="nomor_kk" value="{{ old('nomor_kk', $anggotaJemaat->nomor_kk) }}" class="input w-full font-mono">
                </div>

                <div>
                    <label class="label">Sektor Wilayah Pelayanan</label>
                    @php
                        $baku = \App\Models\SektorUnit::pilihan($anggotaJemaat->jemaat_id);
                    @endphp
                    <input type="text" name="sektor_pelayanan" list="daftar-sektor" value="{{ old('sektor_pelayanan', $anggotaJemaat->sektor_pelayanan) }}" class="input w-full">
                    <datalist id="daftar-sektor">@foreach($baku['sektor'] as $n)<option value="{{ $n }}">@endforeach</datalist>
                </div>
                <div>
                    <label class="label">Unit Pembinaan Khusus</label>
                    <input type="text" name="unit_pelayanan" list="daftar-unit" value="{{ old('unit_pelayanan', $anggotaJemaat->unit_pelayanan) }}" class="input w-full">
                    <datalist id="daftar-unit">@foreach($baku['unit'] as $n)<option value="{{ $n }}">@endforeach</datalist>
                </div>

                <div class="lg:col-span-3 border-t border-slate-200 pt-4 mt-2">
                    <h5 class="text-xs font-bold text-slate-500 mb-4">Baptis &amp; sidi</h5>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        {{-- Catatan di modul sakramen adalah sumber data. Data lama (tanpa akta) masih boleh dikoreksi di sini. --}}
                        @foreach([['Baptis', 'baptis', $anggotaJemaat->dataBaptis], ['Sidi', 'sidi', $anggotaJemaat->dataSidi]] as [$judul, $kunci, $catatan])
                            @if($catatan && ! $catatan->data_lama)
                                <div class="md:col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
                                    <p class="text-slate-500">{{ $judul }}</p>
                                    <p class="font-medium text-slate-800">{{ $catatan->{'tanggal_'.$kunci}?->translatedFormat('d F Y') }} &middot; {{ $catatan->{'tempat_'.$kunci} ?? '-' }}</p>
                                    <a href="{{ route('admin.sakramen.'.$kunci.'.edit', $catatan->id) }}" class="text-xs font-medium text-brand-700 hover:underline">Ubah di modul {{ $judul }}</a>
                                </div>
                            @else
                                <div><label class="label">Tanggal {{ strtolower($judul) }}</label><input type="date" name="tanggal_{{ $kunci }}" value="{{ old('tanggal_'.$kunci, formatTanggalInput($anggotaJemaat->{'tanggal_'.$kunci})) }}" class="input"></div>
                                <div><label class="label">Tempat {{ strtolower($judul) }}</label><input type="text" name="tempat_{{ $kunci }}" value="{{ old('tempat_'.$kunci, $anggotaJemaat->{'tempat_'.$kunci}) }}" class="input"></div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 3: HUBUNGAN KELUARGA --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">III. Struktur Silsilah & Kartu Keluarga</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-slate-50 p-4 border border-slate-200 rounded-lg">
                    <label class="label">Tautan Data Biologis Ayah</label>
                    <select name="ayah_id" id="select-ayah" class="input w-full"></select>
                    <input type="text" name="nama_ayah" value="{{ old('nama_ayah', $anggotaJemaat->nama_ayah) }}" class="input w-full mt-3" placeholder="Atau ketik nama ayah secara manual jika tidak terdata...">
                </div>
                <div class="bg-slate-50 p-4 border border-slate-200 rounded-lg">
                    <label class="label">Tautan Data Biologis Ibu</label>
                    <select name="ibu_id" id="select-ibu" class="input w-full"></select>
                    <input type="text" name="nama_ibu" value="{{ old('nama_ibu', $anggotaJemaat->nama_ibu) }}" class="input w-full mt-3" placeholder="Atau ketik nama ibu secara manual jika tidak terdata...">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Kedudukan & Status Dalam Kartu Keluarga (KK) <span class="text-red-600">*</span></label>
                    <select name="status_dalam_keluarga" required class="input w-full font-bold">
                        @foreach(['Kepala Keluarga','Istri','Anak','Famili Lain'] as $s)
                            <option value="{{ $s }}" {{ old('status_dalam_keluarga', $anggotaJemaat->status_dalam_keluarga) == $s ? 'selected' : '' }}>{{ strtoupper($s) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- SECTION 4: ANALISIS RENSTRA --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">IV. Analisis Kesejahteraan & Kapabilitas Digital (Renstra)</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div>
                    <label class="label">Status Konstruksi Rumah</label>
                    <select name="kondisi_rumah" class="input w-full">
                        <option value="">-- Pilih --</option>
                        @foreach(['Permanen','Semi-Permanen','Darurat/Kayu'] as $kr)
                            <option value="{{ $kr }}" {{ old('kondisi_rumah', $anggotaJemaat->kondisi_rumah) == $kr ? 'selected' : '' }}>{{ strtoupper($kr) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Legalitas Kepemilikan Rumah</label>
                    <select name="status_kepemilikan_rumah" class="input w-full">
                        <option value="">-- Pilih --</option>
                        @foreach(['Milik Sendiri','Sewa','Menumpang','Dinas'] as $sr)
                            <option value="{{ $sr }}" {{ old('status_kepemilikan_rumah', $anggotaJemaat->status_kepemilikan_rumah) == $sr ? 'selected' : '' }}>{{ strtoupper($sr) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Estimasi Pengeluaran Rutin</label>
                    <select name="rentang_pengeluaran" class="input w-full">
                        <option value="">-- Pilih --</option>
                        @foreach(['< 1jt','1jt - 3jt','> 3jt'] as $rp)
                            <option value="{{ $rp }}" {{ old('rentang_pengeluaran', $anggotaJemaat->rentang_pengeluaran) == $rp ? 'selected' : '' }}>{{ strtoupper($rp) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div>
                    <label class="label">Pekerjaan / Mata Pencaharian</label>
                    <input type="text" name="pekerjaan_utama" value="{{ old('pekerjaan_utama', $anggotaJemaat->pekerjaan_utama) }}" class="input w-full">
                </div>
                <div>
                    <label class="label">Kepemilikan Perangkat Cerdas (Smartphone)</label>
                    <select name="punya_smartphone" class="input w-full">
                        <option value="0" {{ old('punya_smartphone', $anggotaJemaat->punya_smartphone) == 0 ? 'selected' : '' }}>TIDAK MEMILIKI</option>
                        <option value="1" {{ old('punya_smartphone', $anggotaJemaat->punya_smartphone) == 1 ? 'selected' : '' }}>YA, MEMILIKI</option>
                    </select>
                </div>
                <div>
                    <label class="label">Akses Jaringan Internet Domestik</label>
                    <select name="akses_internet" class="input w-full">
                        <option value="0" {{ old('akses_internet', $anggotaJemaat->akses_internet) == 0 ? 'selected' : '' }}>TIDAK TERSEDIA</option>
                        <option value="1" {{ old('akses_internet', $anggotaJemaat->akses_internet) == 1 ? 'selected' : '' }}>YA, TERSEDIA</option>
                    </select>
                </div>
            </div>

            {{-- Aset Ekonomi --}}
            <div class="mt-4 p-4 bg-white border border-slate-300 rounded-lg">
                <label class="label border-b border-slate-100 pb-2">Potensi Ekonomi Produktif & Aset Alam</label>
                <div class="flex flex-wrap gap-4">
                    @php 
                        $asetArray = $anggotaJemaat->aset_ekonomi ? explode(', ', $anggotaJemaat->aset_ekonomi) : [];
                    @endphp
                    @foreach(['Perkebunan', 'Peternakan', 'Perikanan', 'Kehutanan', 'Usaha Mikro', 'Transportasi'] as $aset)
                    <label class="inline-flex items-center cursor-pointer p-2 bg-slate-50 border border-slate-200 rounded-lg hover:bg-slate-100 transition">
                        <input type="checkbox" name="aset_ekonomi[]" value="{{ $aset }}" class="rounded-lg border-slate-400 text-slate-800 focus:ring-slate-800 h-4 w-4" {{ in_array($aset, $asetArray) ? 'checked' : '' }}>
                        <span class="ml-2 text-xs font-bold text-slate-700">{{ $aset }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4 pb-10">
            <button type="submit" class="px-8 py-3 bg-brand-800 text-white text-xs font-bold rounded-lg shadow-sm hover:bg-brand-900 transition flex items-center">
                <i data-lucide="save"></i> Perbarui Pangkalan Data
            </button>
        </div>

    </div>
</form>

{{-- SCRIPTS SELECT2 --}}
@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        function initSelect2(id, initialData) {
            $(id).select2({
                placeholder: '-- Pencarian Biodata Pangkalan Data --',
                ajax: {
                    url: "{{ route('admin.anggota-jemaat.search') }}",
                    dataType: 'json',
                    delay: 350,
                    data: function (params) { return { q: params.term }; },
                    processResults: function (data) { return { results: data }; },
                    cache: true
                }
            });
            if(initialData) {
                var option = new Option(initialData.text, initialData.id, true, true);
                $(id).append(option).trigger('change');
            }
        }

        @if($anggotaJemaat->ayah_id)
            initSelect2('#select-ayah', { id: '{{ $anggotaJemaat->ayah_id }}', text: '{{ $anggotaJemaat->ayah->nama_lengkap }}' });
        @else
            initSelect2('#select-ayah');
        @endif

        @if($anggotaJemaat->ibu_id)
            initSelect2('#select-ibu', { id: '{{ $anggotaJemaat->ibu_id }}', text: '{{ $anggotaJemaat->ibu->nama_lengkap }}' });
        @else
            initSelect2('#select-ibu');
        @endif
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