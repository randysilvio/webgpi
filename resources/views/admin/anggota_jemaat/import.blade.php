@extends('layouts.app')

@section('title', 'Migrasi Pangkalan Data Anggota Jemaat')

@section('content')
<div class="max-w-2xl mx-auto mt-8">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
        
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <div>
                <h2 class="card-title">Import Buku Induk Anggota</h2>
                <p class="text-[13px] font-medium text-slate-700 mt-1">Sistem migrasi massal menggunakan format Excel / CSV.</p>
            </div>
            <a href="{{ route('admin.anggota-jemaat.index') }}" class="text-slate-400 hover:text-red-700 transition" title="Batal & Tutup"><i data-lucide="x" class="text-lg"></i></a>
        </div>

        <div class="p-6 md:p-8">

            <form action="{{ route('admin.anggota-jemaat.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="space-y-6">
                    
                    {{-- Dropdown Jemaat Select2 --}}
                    <div class="bg-slate-50 p-5 rounded-lg border border-slate-300 shadow-sm">
                        <label class="label" for="select-jemaat">Tentukan Target Jemaat Induk <span class="text-red-600">*</span></label>
                        <select name="jemaat_id" id="select-jemaat" class="input w-full pilih-cari" data-placeholder="Pilih jemaat" required>
                            <option value=""></option>
                            @foreach($jemaatOptions as $id => $nama)
                                <option value="{{ $id }}" @selected(count($jemaatOptions) === 1 || (int) old('jemaat_id') === $id)>{{ $nama }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-slate-500 mt-2 font-bold">
                            Semua baris data dari file Excel akan didaftarkan ke dalam jemaat ini.
                        </p>
                    </div>

                    {{-- Form Upload --}}
                    <div>
                        <label class="label">Dokumen Migrasi (.XLSX / .CSV)</label>
                        <input type="file" name="import_file" required accept=".xlsx, .xls, .csv" class="block w-full">
                    </div>

                    <fieldset>
                        <legend class="label">Bila orangnya sudah terdaftar</legend>
                        <label class="flex items-start gap-2 text-sm text-slate-700"><input type="radio" name="cara" value="lengkapi" class="mt-1" @checked(old('cara', 'lengkapi') === 'lengkapi')>
                            <span><b>Lengkapi yang kosong saja.</b> Data yang sudah terisi di web tidak berubah. Pakai ini untuk data lama.</span></label>
                        <label class="flex items-start gap-2 text-sm text-slate-700 mt-2"><input type="radio" name="cara" value="timpa" class="mt-1" @checked(old('cara') === 'timpa')>
                            <span><b>Timpa dengan isi berkas.</b> Pakai ini untuk berkas hasil ekspor yang baru saja diperbaiki. Kolom kosong tetap tidak menghapus data.</span></label>
                        <p class="text-xs text-slate-500 mt-3">Nama yang hanya mirip dengan warga terdaftar (tanggal lahir atau keluarganya sama) tidak dimasukkan dulu, tetapi dilaporkan untuk diperiksa.</p>
                        <label class="flex items-start gap-2 text-sm text-slate-700 mt-2"><input type="checkbox" name="mirip_baru" value="1" class="mt-1" @checked(old('mirip_baru'))>
                            <span>Laporannya sudah diperiksa: yang mirip memang orang lain, masukkan sebagai orang baru.</span></label>
                        <p class="text-xs text-slate-500 mt-2">Sektor dan unit yang disebut di berkas didaftarkan otomatis bila belum ada.</p>
                    </fieldset>
                </div>

                <div class="flex flex-col sm:flex-row justify-between items-center pt-6 border-t border-slate-200 mt-8 gap-4">
                    <a href="{{ route('admin.anggota-jemaat.export', ['template' => 'yes']) }}" class="btn-light">
                        Unduh Format Template (Wajib)
                    </a>
                    <button type="submit" class="btn-primary w-full sm:w-auto">
                        Eksekusi Migrasi Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('admin.sakramen._pilih')
@push('scripts')
<script>
    // Memilih jemaat adalah langkah pertama: di komputer daftarnya langsung terbuka, tinggal ketik.
    $(function () {
        const pilih = $('#select-jemaat');
        if (! pilih.val() && matchMedia('(hover: hover) and (pointer: fine)').matches) pilih.select2('open');
    });
</script>
@endpush
@endsection
