@extends('layouts.app')

@section('title', 'Pembaruan Data Personel')

@section('content')
<div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="page-title">Pembaruan Buku Induk: {{ $pegawai->nama_lengkap }}</h2>
        <p class="text-xs text-slate-600 mt-1">Sistem modifikasi catatan administrasi personel.</p>
    </div>
    <a href="{{ route('admin.kepegawaian.pegawai.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center">
        Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.kepegawaian.pegawai.update', $pegawai->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <div class="space-y-6">

        {{-- PANEL I: IDENTITAS DASAR --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="card-title border-b border-slate-300 pb-2 mb-4">I. Informasi Identitas Diri</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="label">Gelar Depan</label>
                    <input type="text" name="gelar_depan" value="{{ old('gelar_depan', $pegawai->gelar_depan) }}" 
                        class="input w-full">
                </div>
                <div>
                    <label class="label">Nama Lengkap <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $pegawai->nama_lengkap) }}" required 
                        class="input w-full">
                    @error('nama_lengkap') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Gelar Belakang</label>
                    <input type="text" name="gelar_belakang" value="{{ old('gelar_belakang', $pegawai->gelar_belakang) }}" 
                        class="input w-full">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                <div>
                    <label class="label">NIP / NIPG <span class="text-red-600">*</span></label>
                    <input type="text" name="nipg" value="{{ old('nipg', $pegawai->nipg) }}" required 
                        class="input w-full bg-yellow-50">
                    @error('nipg') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">NIK KTP Nasional</label>
                    <input type="text" name="nik_ktp" value="{{ old('nik_ktp', $pegawai->nik_ktp) }}" 
                        class="input w-full">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                <div>
                    <label class="label">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $pegawai->tempat_lahir) }}" 
                        class="input w-full">
                </div>
                <div>
                    <label class="label">Tanggal Lahir <span class="text-red-600">*</span></label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $pegawai->tanggal_lahir ? \Carbon\Carbon::parse($pegawai->tanggal_lahir)->format('Y-m-d') : '') }}" required 
                        class="input w-full">
                    @error('tanggal_lahir') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Jenis Kelamin <span class="text-red-600">*</span></label>
                    <select name="jenis_kelamin" class="input w-full" required>
                        <option value="L" {{ old('jenis_kelamin', $pegawai->jenis_kelamin) == 'L' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="P" {{ old('jenis_kelamin', $pegawai->jenis_kelamin) == 'P' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                    @error('jenis_kelamin') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                <div>
                    <label class="label">Status Pernikahan</label>
                    <select name="status_pernikahan" class="input w-full">
                        <option value="Belum Menikah" {{ old('status_pernikahan', $pegawai->status_pernikahan) == 'Belum Menikah' ? 'selected' : '' }}>Belum Menikah</option>
                        <option value="Menikah" {{ old('status_pernikahan', $pegawai->status_pernikahan) == 'Menikah' ? 'selected' : '' }}>Menikah</option>
                        <option value="Cerai Hidup" {{ old('status_pernikahan', $pegawai->status_pernikahan) == 'Cerai Hidup' ? 'selected' : '' }}>Cerai Hidup</option>
                        <option value="Cerai Mati" {{ old('status_pernikahan', $pegawai->status_pernikahan) == 'Cerai Mati' ? 'selected' : '' }}>Cerai Mati</option>
                    </select>
                </div>
                <div>
                    <label class="label">Golongan Darah</label>
                    <select name="golongan_darah" class="input w-full">
                        <option value="">Bebas</option>
                        @foreach(['A', 'B', 'AB', 'O'] as $goldar)
                            <option value="{{ $goldar }}" {{ old('golongan_darah', $pegawai->golongan_darah) == $goldar ? 'selected' : '' }}>{{ $goldar }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- PANEL II: KEDINASAN --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="card-title border-b border-slate-300 pb-2 mb-4">II. Penugasan & Kedinasan</h4>
            
            @include('admin.pegawai._klasifikasi')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6 border-t border-slate-200 pt-4">
                @if(\App\Support\Penempatan::terkunci($pegawai))
                <div class="col-span-full flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <div>
                        <p class="text-sm font-medium text-slate-700">Tempat tugas</p>
                        <p class="text-slate-900">{{ $pegawai->jemaat->nama_jemaat ?? ($pegawai->klasis ? 'Kantor klasis' : 'Kantor Sinode') }}@if($pegawai->klasis), {{ $pegawai->klasis->nama_klasis }}@endif</p>
                        <p class="hint">Berubah hanya lewat SK Mutasi, supaya riwayat, masa tugas, dan keluarganya ikut tercatat.</p>
                        @error('jemaat_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    @if($sk = \App\Support\Penempatan::menunggu($pegawai))
                        <a href="{{ route('admin.mutasi.show', $sk->id) }}" class="btn-light">Lihat SK yang menunggu berlaku</a>
                    @else
                        <a href="{{ route('admin.kepegawaian.pegawai.mutasi.create', $pegawai->id) }}" class="btn-light">Buat SK Mutasi</a>
                    @endif
                </div>
                @else
                <div>
                    <label class="label" for="klasis_id">Penempatan Klasis</label>
                    <select id="klasis_id" name="klasis_id" onchange="loadJemaat(this.value)" class="input w-full">
                        <option value="">Diperbantukan Sinode (Pusat)</option>
                        @foreach(App\Models\Klasis::all() as $klasis)
                            <option value="{{ $klasis->id }}" {{ old('klasis_id', $pegawai->klasis_id) == $klasis->id ? 'selected' : '' }}>{{ $klasis->nama_klasis }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="jemaat_id">Penempatan Jemaat</label>
                    <select id="jemaat_id" name="jemaat_id" class="input w-full">
                        <option value="">Silakan Pilih Klasis Dulu</option>
                    </select>
                    <p class="hint">Isi tempat tugasnya sekarang. Setelah disimpan, perpindahan berikutnya dicatat lewat SK Mutasi.</p>
                    @error('jemaat_id') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                @endif
                @include('admin.pegawai._ibadah')
            </div>
        </div>

        @include('admin.pegawai._administrasi')

        {{-- PANEL III: KONTAK & MEDIA --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="card-title border-b border-slate-300 pb-2 mb-4">III. Kontak & Foto Diri</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-6">
                    <div>
                        <label class="label">Email (Akses Sistem)</label>
                        <input type="email" name="email" value="{{ old('email', $pegawai->email) }}" 
                            class="input w-full">
                        @error('email') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Nomor Telepon / WhatsApp</label>
                        <input type="text" name="no_hp" value="{{ old('no_hp', $pegawai->no_hp) }}" 
                            class="input w-full">
                    </div>
                    <div>
                        <label class="label">Alamat Domisili Tetap</label>
                        <textarea name="alamat_domisili" rows="3" class="input w-full">{{ old('alamat_domisili', $pegawai->alamat_domisili) }}</textarea>
                    </div>
                </div>
                
                <div>
                    <label class="label">Ganti Pas Foto Resmi</label>
                    <div class="bg-slate-50 border border-slate-300 border-dashed rounded-lg p-4 text-center">
                        <input type="file" name="foto_diri" accept="image/*" class="w-full cursor-pointer">
                        @if($pegawai->foto_diri)
                            <div class="mt-4 inline-block relative border border-slate-200/80 shadow-halus bg-white p-1">
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($pegawai->foto_diri) }}" class="h-24 w-auto object-cover rounded-lg">
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="btn-primary">
                Perbarui Data
            </button>
        </div>

    </div>
</form>

@push('scripts')
<script>
    function togglePendetaFields() {
        const jenis = document.getElementById('jenis_pegawai').value;
        const field = document.getElementById('field_pendeta');
        if (jenis === 'Pendeta') {
            field.classList.remove('hidden');
        } else {
            field.classList.add('hidden');
        }
    }

    function loadJemaat(klasisId) {
        const jemaatSelect = document.getElementById('jemaat_id');
        const currentJemaatId = "{{ $pegawai->jemaat_id }}";

        jemaatSelect.innerHTML = '<option value="">Memuat Pangkalan Data...</option>';
        if(!klasisId) {
            jemaatSelect.innerHTML = '<option value="">Silakan Pilih Klasis Dulu</option>';
            return;
        }
        fetch(`/api/jemaat-by-klasis/${klasisId}`)
            .then(res => res.json())
            .then(data => {
                jemaatSelect.innerHTML = '<option value="">Tentukan Jemaat</option>';
                data.forEach(j => {
                    const selected = j.id == currentJemaatId ? 'selected' : '';
                    jemaatSelect.add(new Option(j.nama_jemaat, j.id, false, !! selected));
                });
            });
    }

    document.addEventListener('DOMContentLoaded', () => {
        togglePendetaFields();
        if(document.getElementById('klasis_id')?.value) {
            loadJemaat(document.getElementById('klasis_id').value);
        }
    });
</script>
@endpush
@endsection