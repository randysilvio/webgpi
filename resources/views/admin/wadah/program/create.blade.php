@extends('layouts.app')

@section('title', 'Penyusunan Program Kerja')

@section('content')
<div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Registrasi Program Baru</h2>
        <p class="text-xs text-slate-600 mt-1">Sistem Perencanaan dan Pembuatan Matriks Program Kategorial Berjenjang.</p>
    </div>
    <a href="{{ route('admin.wadah.program.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center mt-3 md:mt-0">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.wadah.program.store') }}" method="POST">
    @csrf
    <div class="space-y-6 max-w-5xl mx-auto">
        
        {{-- KELOMPOK I: KONTEKS STRUKTURAL --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Parameter & Hierarki Pelaksanaan</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="label">Tahun Anggaran Berjalan <span class="text-red-600">*</span></label>
                    <select id="tahun_program" name="tahun_program" onchange="updateParentOptions()" class="input w-full bg-slate-50 font-mono font-bold">
                        @for($i = date('Y') + 1; $i >= 2020; $i--)
                            <option value="{{ $i }}" {{ old('tahun_program', date('Y')) == $i ? 'selected' : '' }}>Tahun {{ $i }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="label">Wadah Kategorial Penyelenggara <span class="text-red-600">*</span></label>
                    <select id="jenis_wadah_id" name="jenis_wadah_id" required onchange="updateParentOptions()" class="input w-full">
                        <option value="">-- Pilihan Wadah Kategorial --</option>
                        @foreach($jenisWadahs as $wadah)
                            <option value="{{ $wadah->id }}" {{ old('jenis_wadah_id') == $wadah->id ? 'selected' : '' }}>{{ strtoupper($wadah->nama_wadah) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label">Tingkat Kewenangan Pelaksanaan <span class="text-red-600">*</span></label>
                    <select id="tingkat" name="tingkat" required onchange="handleLokasiChange()" class="input w-full">
                        @if(array_key_exists('sinode', \App\Support\Wilayah::tingkatPilihan()))<option value="sinode" {{ old('tingkat') == 'sinode' ? 'selected' : '' }}>Pusat Sinode</option>@endif
                        @if(array_key_exists('klasis', \App\Support\Wilayah::tingkatPilihan()))<option value="klasis" {{ old('tingkat') == 'klasis' ? 'selected' : '' }}>Regional Klasis</option>@endif
                        @if(array_key_exists('jemaat', \App\Support\Wilayah::tingkatPilihan()))<option value="jemaat" {{ old('tingkat') == 'jemaat' ? 'selected' : '' }}>Lokal Jemaat</option>@endif
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                <div id="div_klasis" class="hidden">
                    <label class="label">Teritorial Klasis <span class="text-red-600">*</span></label>
                    <select id="klasis_id" name="klasis_id" class="input w-full" onchange="loadJemaat(this.value); updateParentOptions();">
                        <option value="">-- Lokasi Klasis Terpilih --</option>
                        @foreach($klasisList as $klasis)
                            <option value="{{ $klasis->id }}" {{ old('klasis_id') == $klasis->id ? 'selected' : '' }}>{{ strtoupper($klasis->nama_klasis) }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="div_jemaat" class="hidden">
                    <label class="label">Teritorial Jemaat <span class="text-red-600">*</span></label>
                    <select id="jemaat_id" name="jemaat_id" class="input w-full">
                        <option value="">-- Menunggu Data Klasis --</option>
                        @foreach($jemaatList as $jemaat)
                            <option value="{{ $jemaat->id }}" {{ old('jemaat_id') == $jemaat->id ? 'selected' : '' }}>{{ strtoupper($jemaat->nama_jemaat) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- KELOMPOK II: DESKRIPSI KEGIATAN --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">II. Rincian & Klasifikasi Program</h4>
            
            <div class="bg-brand-50 border border-brand-200 p-4 rounded-lg mb-6">
                <label class="label text-brand-900">Tautan Program Induk Berjenjang (Opsional)</label>
                <select id="parent_program_id" name="parent_program_id" class="input w-full font-bold">
                    <option value="">-- Bukan Program Turunan (Mandiri) --</option>
                </select>
                <p class="text-xs text-brand-800 mt-1.5 font-bold"><i data-lucide="info"></i> Jika program Jemaat, sistem akan menarik data Program Klasis. Jika program Klasis, menarik data Program Sinode.</p>
            </div>

            <div class="space-y-6">
                <div>
                    <label class="label">Nomenklatur Program / Kegiatan <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_program" value="{{ old('nama_program') }}" required placeholder="Contoh: Ibadah Padang Gabungan Kaum Bapak" 
                        class="input w-full bg-slate-50 font-bold">
                </div>

                <div>
                    <label class="label">Target / Capaian Output (Tujuan)</label>
                    <textarea name="tujuan" rows="2" placeholder="Uraikan luaran spesifik yang diharapkan..." 
                        class="input w-full">{{ old('tujuan') }}</textarea>
                </div>

                <div>
                    <label class="label">Deskripsi & Metode Pelaksanaan</label>
                    <textarea name="deskripsi" rows="3" placeholder="Rincian teknis kegiatan..." 
                        class="input w-full">{{ old('deskripsi') }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="label">Unit Penanggung Jawab (PIC)</label>
                        <input type="text" name="penanggung_jawab" value="{{ old('penanggung_jawab') }}" placeholder="Cth: Bidang Organisasi / Seksi Ibadah" 
                            class="input w-full">
                    </div>
                    <div>
                        <label class="label">Estimasi Kebutuhan Anggaran (RAB)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 font-bold text-xs">Rp</span>
                            <input type="number" name="target_anggaran" value="{{ old('target_anggaran') }}" placeholder="0" 
                                class="input w-full pl-9 pr-3 font-mono text-right bg-slate-50 font-bold">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Ajukan Program Kerja
            </button>
        </div>

    </div>
</form>

@push('scripts')
<script>
    function handleLokasiChange() {
        const tingkat = document.getElementById('tingkat').value;
        const divKlasis = document.getElementById('div_klasis');
        const divJemaat = document.getElementById('div_jemaat');
        const klasisIdInput = document.getElementById('klasis_id');
        
        divKlasis.classList.add('hidden');
        divJemaat.classList.add('hidden');

        if (tingkat === 'klasis') {
            divKlasis.classList.remove('hidden');
        } else if (tingkat === 'jemaat') {
            divKlasis.classList.remove('hidden');
            divJemaat.classList.remove('hidden');
        }
        updateParentOptions();
    }

    function loadJemaat(klasisId) {
        const jemaatSelect = document.getElementById('jemaat_id');
        jemaatSelect.innerHTML = '<option value="">Memuat Pangkalan Data...</option>';
        if(!klasisId) {
            jemaatSelect.innerHTML = '<option value="">-- Menunggu Data Klasis --</option>';
            return;
        }

        fetch(`/api/jemaat-by-klasis/${klasisId}`)
            .then(response => response.json())
            .then(data => {
                jemaatSelect.innerHTML = '<option value="">-- Tentukan Lokal Jemaat --</option>';
                data.forEach(jemaat => {
                    jemaatSelect.innerHTML += `<option value="${jemaat.id}">${jemaat.nama_jemaat}</option>`;
                });
            });
    }

    function updateParentOptions() {
        const tingkat = document.getElementById('tingkat').value;
        const wadahId = document.getElementById('jenis_wadah_id').value;
        const tahun = document.getElementById('tahun_program').value;
        const klasisId = document.getElementById('klasis_id').value;
        const parentSelect = document.getElementById('parent_program_id');

        if ((tingkat !== 'jemaat' && tingkat !== 'klasis') || !wadahId || !tahun) {
            parentSelect.innerHTML = '<option value="">-- Bukan Program Turunan (Mandiri) --</option>';
            return;
        }

        let url = `{{ route('admin.wadah.program.get-parents') }}?tingkat=${tingkat}&wadah_id=${wadahId}&tahun=${tahun}`;
        if (tingkat === 'jemaat') {
            if(!klasisId) {
                parentSelect.innerHTML = '<option value="">-- Pilih Klasis Dahulu --</option>';
                return;
            }
            url += `&klasis_id=${klasisId}`;
        }

        parentSelect.innerHTML = '<option value="">Menyelaraskan data program induk...</option>';

        fetch(url)
            .then(response => response.json())
            .then(data => {
                parentSelect.innerHTML = '<option value="">-- Bukan Program Turunan (Mandiri) --</option>';
                if (data.length > 0) {
                    data.forEach(program => {
                        parentSelect.innerHTML += `<option value="${program.id}">[INDUK] ${program.nama_program}</option>`;
                    });
                }
            })
            .catch(err => {
                parentSelect.innerHTML = '<option value="">Koneksi server gagal</option>';
            });
    }

    // Trigger on load
    document.addEventListener('DOMContentLoaded', function() {
        handleLokasiChange();
    });
</script>
@endpush
@endsection