@extends('layouts.app')

@section('title', 'Import Data Klasis')

@section('content')
<div class="max-w-2xl mx-auto mt-8">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
        
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-slate-900 text-sm">Migrasi Direktori Klasis</h2>
                <p class="text-xs font-bold text-slate-500 mt-1">Sistem import pangkalan data Klasis dari format Excel / CSV.</p>
            </div>
            <a href="{{ route('admin.klasis.index') }}" class="text-slate-400 hover:text-red-700 transition" title="Batal & Tutup"><i data-lucide="x" class="text-lg"></i></a>
        </div>

        <div class="p-6 md:p-8">

            <form action="{{ route('admin.klasis.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="space-y-6">
                    
                    {{-- Instruksi / Peringatan --}}
                    <div class="bg-brand-50 border border-brand-200 p-4 rounded-lg text-xs text-brand-800">
                        <p class="font-bold mb-1 text-xs"><i data-lucide="info"></i> Peraturan Integritas Data</p>
                        <p>Kolom <strong>Nama Klasis</strong> wajib. Klasis yang kode atau namanya sudah ada akan <strong>diperbarui</strong>, bukan digandakan; sel kosong tidak menghapus data lama. Ketua MPK diisi dengan NIPG pegawai.</p>
                        <a href="{{ route('admin.klasis.export', ['template' => 'yes']) }}" class="inline-flex items-center gap-1 mt-3 text-xs font-semibold text-green-800 bg-green-100 border border-green-300 hover:bg-green-200 px-3 py-1.5 rounded-lg"><i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh templat impor klasis</a>
                    </div>

                    {{-- Form Upload --}}
                    <div>
                        <label class="label">Dokumen Migrasi (.XLSX / .CSV) <span class="text-red-600">*</span></label>
                        <div class="p-6 border-2 border-dashed border-slate-300 rounded-lg bg-white text-center hover:bg-slate-50 transition cursor-pointer relative">
                            <i data-lucide="file-spreadsheet" class="text-4xl text-green-700 mb-3 block pointer-events-none"></i>
                            <input type="file" name="import_file" required accept=".xlsx, .xls, .csv" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <div class="text-xs font-semibold text-slate-700 pointer-events-none">Pilih Atau Seret Dokumen Excel Kesini</div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row justify-between items-center pt-6 border-t border-slate-200 mt-8 gap-4">
                    {{-- Opsional: Jika Anda membuat sistem template Klasis, aktifkan rute ini --}}
                    <button type="button" onclick="alert('Templat standar belum diaktifkan untuk modul Klasis.')" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition flex items-center px-4 py-2 rounded-lg border border-slate-200 bg-slate-50 cursor-not-allowed">
                        <i data-lucide="download"></i> Unduh Templat
                    </button>
                    
                    <button type="submit" class="w-full sm:w-auto bg-brand-800 hover:bg-brand-900 text-white font-bold py-3 px-8 rounded-lg text-xs transition shadow-md flex items-center justify-center">
                        Eksekusi Migrasi Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection