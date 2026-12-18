@extends('layouts.app')

@section('title', 'Registrasi Pos Anggaran Baru')

@section('content')
<div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Registrasi Pos Anggaran</h2>
        <p class="text-xs text-slate-600 mt-1">Sistem Perencanaan dan Pembuatan Matriks Anggaran Kategorial.</p>
    </div>
    <a href="{{ route('admin.wadah.anggaran.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center mt-3 md:mt-0">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.wadah.anggaran.store') }}" method="POST">
    @csrf
    <div class="space-y-6 max-w-5xl mx-auto">
        
        {{-- KELOMPOK I: KONTEKS STRUKTURAL --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Parameter & Konteks Pelaksanaan</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="label">Tahun Anggaran Berjalan <span class="text-red-600">*</span></label>
                    <select id="tahun_anggaran" name="tahun_anggaran" onchange="loadPrograms()" class="input w-full bg-slate-50 font-mono font-bold">
                        @for($i = date('Y') + 1; $i >= 2020; $i--)
                            <option value="{{ $i }}" {{ old('tahun_anggaran', date('Y')) == $i ? 'selected' : '' }}>Tahun {{ $i }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="label">Wadah Kategorial Penyelenggara <span class="text-red-600">*</span></label>
                    <select id="jenis_wadah_id" name="jenis_wadah_id" required onchange="loadPrograms()" class="input w-full">
                        <option value="">-- Pilihan Wadah Kategorial --</option>
                        @foreach($jenisWadahs as $wadah)
                            <option value="{{ $wadah->id }}" {{ old('jenis_wadah_id') == $wadah->id ? 'selected' : '' }}>{{ strtoupper($wadah->nama_wadah) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label">Hierarki Kewenangan <span class="text-red-600">*</span></label>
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
                    <select id="klasis_id" name="klasis_id" class="input w-full" onchange="loadJemaat(this.value); loadPrograms();">
                        <option value="">-- Lokasi Klasis Terpilih --</option>
                        @foreach($klasisList as $klasis)
                            <option value="{{ $klasis->id }}" {{ old('klasis_id') == $klasis->id ? 'selected' : '' }}>{{ strtoupper($klasis->nama_klasis) }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="div_jemaat" class="hidden">
                    <label class="label">Teritorial Jemaat <span class="text-red-600">*</span></label>
                    <select id="jemaat_id" name="jemaat_id" class="input w-full" onchange="loadPrograms();">
                        <option value="">-- Menunggu Data Klasis --</option>
                        @foreach($jemaatList as $jemaat)
                            <option value="{{ $jemaat->id }}" {{ old('jemaat_id') == $jemaat->id ? 'selected' : '' }}>{{ strtoupper($jemaat->nama_jemaat) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- KELOMPOK II: DESKRIPSI KEUANGAN --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">II. Rincian & Target Anggaran</h4>
            
            <div class="bg-brand-50 border border-brand-200 p-4 rounded-lg mb-6">
                <label class="label text-brand-900">Tautan Program Kerja (Opsional)</label>
                <select id="program_kerja_id" name="program_kerja_id" class="input w-full font-bold">
                    <option value="">-- Bukan Anggaran Program (Anggaran Rutin) --</option>
                </select>
                <p class="text-xs text-brand-800 mt-1.5 font-bold"><i data-lucide="info"></i> Tautkan jika pos anggaran ini dirancang untuk mendanai program spesifik.</p>
            </div>

            <div class="space-y-6">
                <div>
                    <label class="label">Nomenklatur Pos Anggaran <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_pos_anggaran" value="{{ old('nama_pos_anggaran') }}" required placeholder="Contoh: Belanja Konsumsi Ibadah Padang" 
                        class="input w-full bg-slate-50">
                    @error('nama_pos_anggaran') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="label">Klasifikasi Arus Kas <span class="text-red-600">*</span></label>
                        <select name="jenis_anggaran" required class="input w-full">
                            <option value="penerimaan" {{ old('jenis_anggaran') == 'penerimaan' ? 'selected' : '' }}>Penerimaan (Pemasukan)</option>
                            <option value="pengeluaran" {{ old('jenis_anggaran') == 'pengeluaran' ? 'selected' : '' }}>Pengeluaran (Belanja)</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Target Nominal Anggaran (Rp) <span class="text-red-600">*</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 font-bold text-xs">Rp</span>
                            <input type="number" name="jumlah_target" value="{{ old('jumlah_target') }}" required placeholder="0" 
                                class="input w-full pl-9 pr-3 font-mono text-right bg-slate-50 font-bold">
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-200 pt-4">
                    <label class="label">Deskripsi & Catatan Penggunaan Tambahan</label>
                    <textarea name="keterangan" rows="3" placeholder="Rincian penjelasan pos anggaran..." 
                        class="input w-full">{{ old('keterangan') }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Daftarkan Pos Anggaran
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
        
        divKlasis.classList.add('hidden');
        divJemaat.classList.add('hidden');

        if (tingkat === 'klasis') {
            divKlasis.classList.remove('hidden');
        } else if (tingkat === 'jemaat') {
            divKlasis.classList.remove('hidden');
            divJemaat.classList.remove('hidden');
        }
        loadPrograms();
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

    function loadPrograms() {
        const tahun = document.getElementById('tahun_anggaran').value;
        const wadah = document.getElementById('jenis_wadah_id').value;
        const tingkat = document.getElementById('tingkat').value;
        const klasis = document.getElementById('klasis_id').value;
        const jemaat = document.getElementById('jemaat_id').value;
        const progSelect = document.getElementById('program_kerja_id');

        if(!tahun || !wadah || !tingkat) {
            progSelect.innerHTML = '<option value="">-- Bukan Anggaran Program (Anggaran Rutin) --</option>';
            return;
        }

        let url = `{{ route('admin.wadah.anggaran.get-programs') }}?tahun=${tahun}&wadah_id=${wadah}&tingkat=${tingkat}`;
        if(tingkat === 'klasis') url += `&klasis_id=${klasis}`;
        if(tingkat === 'jemaat') url += `&jemaat_id=${jemaat}`;

        progSelect.innerHTML = '<option value="">Menyelaraskan data server...</option>';

        fetch(url)
            .then(response => response.json())
            .then(data => {
                progSelect.innerHTML = '<option value="">-- Bukan Anggaran Program (Anggaran Rutin) --</option>';
                if (data.length > 0) {
                    data.forEach(program => {
                        progSelect.innerHTML += `<option value="${program.id}">${program.nama_program}</option>`;
                    });
                }
            })
            .catch(err => {
                progSelect.innerHTML = '<option value="">Koneksi server gagal</option>';
            });
    }

    // Trigger on load
    document.addEventListener('DOMContentLoaded', function() {
        handleLokasiChange();
    });
</script>
@endpush
@endsection