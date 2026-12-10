@extends('layouts.app')

@section('title', 'Pencatatan Mutasi Personel')
@section('header-title', 'Kepegawaian & Mutasi')

@section('content')
<div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Pencatatan Surat Mutasi</h2>
        <p class="text-xs text-slate-600 mt-1">Formulir perpindahan tugas kedinasan atas nama: <strong class="text-slate-900">{{ $pegawai->nama_lengkap }}</strong></p>
    </div>
    <a href="{{ route('admin.kepegawaian.pegawai.show', $pegawai->id) }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center mt-3 md:mt-0">
        <i data-lucide="arrow-left"></i> Batal & Kembali
    </a>
</div>

<form action="{{ route('admin.mutasi.store', $pegawai->id) }}" method="POST">
    @csrf
    <div class="space-y-6 max-w-5xl mx-auto">

        {{-- PANEL 1: REGISTRASI SURAT KEPUTUSAN --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Legalitas Surat Keputusan (SK)</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="label">Nomor Registrasi SK <span class="text-red-600">*</span></label>
                    <input type="text" name="nomor_sk" value="{{ old('nomor_sk') }}" required 
                        class="input w-full font-mono" placeholder="Cth: 001/SK/MPS/2026">
                    @error('nomor_sk') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Kategori Pergerakan Mutasi <span class="text-red-600">*</span></label>
                    <select id="jenis_mutasi" name="jenis_mutasi" onchange="toggleTujuanFields()" required class="input w-full font-bold">
                        @php
                            $opsiMutasi = [
                                'Rutin' => 'MUTASI RUTIN / PERIODIK',
                                'Khusus' => 'MUTASI KHUSUS / PENEMPATAN AWAL',
                                'Struktural' => 'MUTASI STRUKTURAL',
                                $pegawai->statusPurnabakti() => $pegawai->jenis_pegawai === 'Pendeta' ? 'EMERITUS (PURNABAKTI)' : 'PENSIUN',
                                'Keluar' => 'MENGUNDURKAN DIRI / KELUAR',
                                'Meninggal' => 'MENINGGAL DUNIA',
                            ];
                        @endphp
                        @foreach($opsiMutasi as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis_mutasi') == $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Tanggal SK Ditetapkan <span class="text-red-600">*</span></label>
                    <input type="date" name="tanggal_sk" value="{{ old('tanggal_sk', date('Y-m-d')) }}" required 
                        class="input w-full">
                </div>
                <div>
                    <label class="label">TMT (Tanggal Mulai Tugas / Efektif)</label>
                    <input type="date" name="tanggal_efektif" value="{{ old('tanggal_efektif', date('Y-m-d')) }}" 
                        class="input w-full">
                </div>
            </div>
        </div>

        {{-- PANEL 2: RUTE PERGERAKAN PENUGASAN --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">II. Rute Pergerakan Wilayah</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
                {{-- Kiri: Asal (Readonly) --}}
                <div class="bg-slate-50 p-4 border border-slate-200 rounded-lg">
                    <h5 class="text-xs font-semibold text-slate-400 mb-3 flex items-center">Titik Asal Keberangkatan</h5>
                    
                    {{-- Menyimpan ID Asal ke database secara diam-diam --}}
                    <input type="hidden" name="asal_klasis_id" value="{{ $asalKlasisId }}">
                    <input type="hidden" name="asal_jemaat_id" value="{{ $asalJemaatId }}">
                    
                    <div class="mb-4">
                        <label class="label">Wilayah Klasis Asal</label>
                        <input type="text" readonly value="{{ $pegawai->klasis->nama_klasis ?? 'Kantor Sinode (Pusat)' }}" class="input w-full bg-slate-100 font-bold cursor-not-allowed">
                    </div>
                    <div>
                        <label class="label">Lokal Jemaat Asal</label>
                        <input type="text" readonly value="{{ $pegawai->jemaat->nama_jemaat ?? 'Tanpa Jemaat Lokal' }}" class="input w-full bg-slate-100 font-bold cursor-not-allowed">
                    </div>
                </div>

                {{-- Kanan: Tujuan --}}
                <div id="panel_tujuan" class="bg-brand-50 p-4 border border-brand-200 rounded-lg transition-opacity duration-300">
                    <h5 class="text-xs font-semibold text-brand-800 mb-3 flex items-center"><i data-lucide="arrow-right"></i> Titik Tujuan Penempatan Baru</h5>
                    
                    <div class="mb-4">
                        <label class="label">Wilayah Klasis Tujuan</label>
                        <select id="tujuan_klasis_id" name="tujuan_klasis_id" onchange="loadJemaat(this.value)" class="input w-full">
                            <option value="">- Ditarik Ke Pusat (Sinode) -</option>
                            @foreach($klasisOptions as $id => $nama)
                                <option value="{{ $id }}" {{ old('tujuan_klasis_id') == $id ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Lokal Jemaat Tujuan</label>
                        <select id="tujuan_jemaat_id" name="tujuan_jemaat_id" class="input w-full">
                            <option value="">- Silakan Pilih Klasis Dahulu -</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- PANEL 3: CATATAN --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">III. Catatan Administratif</h4>
            <div>
                <label class="label">Keterangan / Alasan Mutasi (Opsional)</label>
                <textarea name="keterangan" rows="3" class="input w-full bg-slate-50" placeholder="Berikan catatan tambahan jika diperlukan...">{{ old('keterangan') }}</textarea>
            </div>
        </div>

        <div class="flex justify-end pt-2 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Eksekusi Mutasi Pegawai
            </button>
        </div>

    </div>
</form>

@push('scripts')
<script>
    function loadJemaat(klasisId) {
        const jemaatSelect = document.getElementById('tujuan_jemaat_id');
        jemaatSelect.innerHTML = '<option value="">Memuat Pangkalan Data...</option>';
        
        if(!klasisId) {
            jemaatSelect.innerHTML = '<option value="">- Silakan Pilih Klasis Dahulu -</option>';
            return;
        }

        fetch(`/api/jemaat-by-klasis/${klasisId}`)
            .then(res => res.json())
            .then(data => {
                jemaatSelect.innerHTML = '<option value="">-- Tentukan Jemaat Tujuan --</option>';
                data.forEach(j => {
                    jemaatSelect.innerHTML += `<option value="${j.id}">${j.nama_jemaat}</option>`;
                });
            })
            .catch(() => {
                jemaatSelect.innerHTML = '<option value="">- Gagal Memuat Data -</option>';
            });
    }

    function toggleTujuanFields() {
        const jenis = document.getElementById('jenis_mutasi').value;
        const panel = document.getElementById('panel_tujuan');
        const selectKlasis = document.getElementById('tujuan_klasis_id');
        const selectJemaat = document.getElementById('tujuan_jemaat_id');

        const jenisNonAktif = ['Emeritus', 'Pensiun', 'Keluar', 'Meninggal'];

        if (jenisNonAktif.includes(jenis)) {
            panel.classList.add('opacity-50', 'pointer-events-none');
            selectKlasis.value = "";
            selectJemaat.innerHTML = '<option value="">- Otomatis Dinonaktifkan -</option>';
        } else {
            panel.classList.remove('opacity-50', 'pointer-events-none');
            if(selectKlasis.value) {
                loadJemaat(selectKlasis.value);
            } else {
                selectJemaat.innerHTML = '<option value="">- Silakan Pilih Klasis Dahulu -</option>';
            }
        }
    }

    // Trigger saat halaman dimuat
    document.addEventListener('DOMContentLoaded', () => {
        toggleTujuanFields();
        const initialKlasis = document.getElementById('tujuan_klasis_id').value;
        if(initialKlasis) {
            loadJemaat(initialKlasis);
        }
    });
</script>
@endpush
@endsection