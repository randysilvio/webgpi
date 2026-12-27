@extends('layouts.app')

@section('title', 'Import Data Klasis')

@section('content')
<div class="max-w-2xl mx-auto mt-8">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
        
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-slate-900 text-sm">Migrasi Direktori Klasis</h2>
                <p class="text-[13px] font-medium text-slate-700 mt-1">Sistem import pangkalan data Klasis dari format Excel / CSV.</p>
            </div>
            <a href="{{ route('admin.klasis.index') }}" class="text-slate-400 hover:text-red-700 transition" title="Batal & Tutup"><i data-lucide="x" class="text-lg"></i></a>
        </div>

        <div class="p-6 md:p-8">

            <form action="{{ route('admin.klasis.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="space-y-6">
                    
                    {{-- Instruksi / Peringatan --}}
                    <div class="bg-brand-50 border border-brand-200 p-4 rounded-lg text-xs text-brand-800">
                        <p class="font-bold mb-1 text-xs">Peraturan Integritas Data</p>
                        <p>Kolom <strong>Nama Klasis</strong> wajib. Klasis yang kode atau namanya sudah ada akan <strong>diperbarui</strong>, bukan digandakan; sel kosong tidak menghapus data lama. Ketua MPK diisi dengan NIPG pegawai.</p>
                        <a href="{{ route('admin.klasis.export', ['template' => 'yes']) }}" class="btn-light btn-sm mt-3">Unduh templat impor klasis</a>
                    </div>

                    {{-- Form Upload --}}
                    <div>
                        <label class="label">Dokumen Migrasi (.XLSX / .CSV) <span class="text-red-600">*</span></label>
                        <input type="file" name="import_file" required accept=".xlsx, .xls, .csv" class="block w-full">
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row justify-end items-center pt-6 border-t border-slate-200 mt-8 gap-4">
                    
                    <button type="submit" class="btn-primary w-full sm:w-auto">
                        Eksekusi Migrasi Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection