@extends('layouts.app')

@section('title', 'Pembaruan Data Pengurus Kategorial')

@section('content')
<div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Pembaruan Data Pengurus</h2>
        <p class="text-xs text-slate-600 mt-1">Penyuntingan arsip personel untuk jabatan: <span class="font-bold text-slate-900">{{ $pengurus->jabatan }}</span></p>
    </div>
    <a href="{{ route('admin.wadah.pengurus.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center mt-3 md:mt-0">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.wadah.pengurus.update', $pengurus->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="space-y-6 max-w-5xl mx-auto">
        
        {{-- PANEL I: KEDUDUKAN STRUKTURAL --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Kedudukan & Wilayah Kerja</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="jenis_wadah_id" class="label">Jenis Wadah Kategorial <span class="text-red-600">*</span></label>
                    <select id="jenis_wadah_id" name="jenis_wadah_id" class="input w-full" required>
                        <option value="">-- Tentukan Wadah Organisasi --</option>
                        @foreach($jenisWadahs as $wadah)
                            <option value="{{ $wadah->id }}" {{ old('jenis_wadah_id', $pengurus->jenis_wadah_id) == $wadah->id ? 'selected' : '' }}>
                                {{ strtoupper($wadah->nama_wadah) }}
                            </option>
                        @endforeach
                    </select>
                    @error('jenis_wadah_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tingkat" class="label">Hierarki Kepengurusan <span class="text-red-600">*</span></label>
                    <select id="tingkat" name="tingkat" class="input w-full" required onchange="handleTingkatChange()">
                        @if(array_key_exists('sinode', \App\Support\Wilayah::tingkatPilihan()))<option value="sinode" {{ old('tingkat', $pengurus->tingkat) == 'sinode' ? 'selected' : '' }}>TINGKAT PUSAT SINODE</option>@endif
                        @if(array_key_exists('klasis', \App\Support\Wilayah::tingkatPilihan()))<option value="klasis" {{ old('tingkat', $pengurus->tingkat) == 'klasis' ? 'selected' : '' }}>TINGKAT KLASIS</option>@endif
                        @if(array_key_exists('jemaat', \App\Support\Wilayah::tingkatPilihan()))<option value="jemaat" {{ old('tingkat', $pengurus->tingkat) == 'jemaat' ? 'selected' : '' }}>TINGKAT JEMAAT</option>@endif
                    </select>
                    @error('tingkat') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                <div id="div_klasis" class="{{ $pengurus->tingkat == 'sinode' ? 'hidden' : '' }}">
                    <label for="klasis_id" class="label">Teritorial Klasis <span class="text-red-600">*</span></label>
                    <select id="klasis_id" name="klasis_id" class="input w-full" onchange="loadJemaat(this.value)">
                        <option value="">-- Pilihan Klasis --</option>
                        @foreach($klasisList as $klasis)
                            <option value="{{ $klasis->id }}" {{ old('klasis_id', $pengurus->klasis_id) == $klasis->id ? 'selected' : '' }}>
                                {{ strtoupper($klasis->nama_klasis) }}
                            </option>
                        @endforeach
                    </select>
                    @error('klasis_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div id="div_jemaat" class="{{ $pengurus->tingkat == 'jemaat' ? '' : 'hidden' }}">
                    <label for="jemaat_id" class="label">Lokal Jemaat <span class="text-red-600">*</span></label>
                    <select id="jemaat_id" name="jemaat_id" class="input w-full">
                        <option value="">-- Menunggu Pilihan Klasis --</option>
                        @foreach($jemaatList as $jemaat)
                            <option value="{{ $jemaat->id }}" {{ old('jemaat_id', $pengurus->jemaat_id) == $jemaat->id ? 'selected' : '' }}>
                                {{ strtoupper($jemaat->nama_jemaat) }}
                            </option>
                        @endforeach
                    </select>
                    @error('jemaat_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- PANEL II: PERSONAL & SK --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">II. Identitas Personal & Legalitas SK</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label for="jabatan" class="label">Nama Jabatan Organisasi <span class="text-red-600">*</span></label>
                    <input id="jabatan" type="text" name="jabatan" value="{{ old('jabatan', $pengurus->jabatan) }}" required list="daftar-jabatan-wadah" autocomplete="off"
                        class="input w-full bg-slate-50" />

                    <datalist id="daftar-jabatan-wadah">
                        @foreach(\App\Models\WadahKategorialPengurus::JABATAN_INTI as $j)
                            <option value="{{ $j }}">
                        @endforeach
                        <option value="Koordinator Seksi Keesaan dan Kesaksian">
                        <option value="Koordinator Seksi Organisasi">
                        <option value="Koordinator Seksi Partisipasi Masyarakat">
                        <option value="Anggota Seksi">
                    </datalist>
                    <p class="text-xs text-slate-500 mt-1">Pengurus inti paling banyak 5 orang: Ketua, Wakil Ketua, Sekretaris, Wakil Sekretaris, Bendahara; selebihnya seksi (PP No. 6 Pasal 4). Masa pelayanan 3 tahun di jemaat, 5 tahun di klasis/sinode.</p>
                    @error('jabatan') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="anggota_jemaat_id" class="label">Anggota jemaat (pengurus)</label>
                    @include('admin.wadah._cari_anggota', ['nilai' => old('anggota_jemaat_id', $pengurus->anggota_jemaat_id), 'teks' => \App\Models\AnggotaJemaat::whereKey(old('anggota_jemaat_id', $pengurus->anggota_jemaat_id))->value('nama_lengkap')])
                    <p class="text-xs text-slate-500 mt-1">Opsional. Untuk wadah khusus (PERWATA/PERPRI), jenis kelamin anggota harus sesuai.</p>
                    @error('anggota_jemaat_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div>
                    <label for="nomor_sk" class="label">Nomor Surat Keputusan (SK)</label>
                    <input id="nomor_sk" type="text" name="nomor_sk" value="{{ old('nomor_sk', $pengurus->nomor_sk) }}" 
                        class="input w-full font-mono" />
                </div>
                <div>
                    <label for="periode_mulai" class="label">Tanggal Berlaku Jabatan <span class="text-red-600">*</span></label>
                    <input id="periode_mulai" type="date" name="periode_mulai" value="{{ old('periode_mulai', $pengurus->periode_mulai ? $pengurus->periode_mulai->format('Y-m-d') : '') }}" required 
                        class="input w-full bg-slate-50" />
                </div>
                <div>
                    <label for="periode_selesai" class="label">Tanggal Berakhir Jabatan <span class="text-red-600">*</span></label>
                    <input id="periode_selesai" type="date" name="periode_selesai" value="{{ old('periode_selesai', $pengurus->periode_selesai ? $pengurus->periode_selesai->format('Y-m-d') : '') }}" required 
                        class="input w-full bg-slate-50" />
                </div>
            </div>

            <div class="border-t border-slate-200 pt-4">
                <label for="is_active" class="inline-flex items-center cursor-pointer">
                    <input id="is_active" type="checkbox" name="is_active" value="1" {{ old('is_active', $pengurus->is_active) ? 'checked' : '' }}
                        class="h-4 w-4 rounded-lg border-slate-300 text-brand-800 focus:ring-brand-800 shadow-sm cursor-pointer">
                    <span class="ml-2 text-xs font-bold text-slate-700">Status Personil Aktif / Menjabat</span>
                </label>
            </div>
        </div>

        <div class="flex justify-end pt-4 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Perbarui Pemegang Jabatan
            </button>
        </div>
    </div>
</form>

@push('scripts')
<script>
    function handleTingkatChange() {
        const tingkat = document.getElementById('tingkat').value;
        const divKlasis = document.getElementById('div_klasis');
        const divJemaat = document.getElementById('div_jemaat');
        const inputKlasis = document.getElementById('klasis_id');
        const inputJemaat = document.getElementById('jemaat_id');

        divKlasis.classList.add('hidden');
        divJemaat.classList.add('hidden');
        inputKlasis.removeAttribute('required');
        inputJemaat.removeAttribute('required');

        if (tingkat === 'klasis') {
            divKlasis.classList.remove('hidden');
            inputKlasis.setAttribute('required', 'required');
        } else if (tingkat === 'jemaat') {
            divKlasis.classList.remove('hidden');
            divJemaat.classList.remove('hidden');
            inputKlasis.setAttribute('required', 'required');
            inputJemaat.setAttribute('required', 'required');
        }
    }

    function loadJemaat(klasisId) {
        const tingkat = document.getElementById('tingkat').value;
        if (tingkat !== 'jemaat') return; 
        
        const jemaatSelect = document.getElementById('jemaat_id');
        const currentJemaatId = "{{ $pengurus->jemaat_id }}"; 

        jemaatSelect.innerHTML = '<option value="">Memuat Pangkalan Data...</option>';

        if (klasisId) {
            fetch(`/api/jemaat-by-klasis/${klasisId}`)
                .then(response => response.json())
                .then(data => {
                    jemaatSelect.innerHTML = '<option value="">-- Pilihan Unit Jemaat --</option>';
                    data.forEach(jemaat => {
                        const selected = jemaat.id == currentJemaatId ? 'selected' : '';
                        jemaatSelect.innerHTML += `<option value="${jemaat.id}" ${selected}>${jemaat.nama_jemaat}</option>`;
                    });
                })
                .catch(error => {
                    jemaatSelect.innerHTML = '<option value="">Gagal merespon jaringan</option>';
                });
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        handleTingkatChange();
    });
</script>
@endpush
@endsection