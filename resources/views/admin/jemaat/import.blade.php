@extends('layouts.app')

@section('title', 'Migrasi Pangkalan Data Jemaat')

@section('content')
<div class="max-w-2xl mx-auto mt-8">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
        
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-slate-900 text-sm">Import Basis Data Jemaat</h2>
                <p class="text-xs font-bold text-slate-500 mt-1">Sistem migrasi massal menggunakan format Excel / CSV.</p>
            </div>
            <a href="{{ route('admin.jemaat.index') }}" class="text-slate-400 hover:text-red-700 transition" title="Batal & Tutup"><i data-lucide="x" class="text-lg"></i></a>
        </div>

        <div class="p-6 md:p-8">
            {{-- Alert Kegagalan --}}
            @if(session('error'))
                <div class="mb-6 bg-red-50 border-red-700 p-4 text-xs text-red-800 rounded-lg shadow-sm flex items-start">
                    <i data-lucide="triangle-alert" class="mt-0.5 mr-3 text-red-600"></i>
                    <div>
                        <p class="font-semibold mb-1">Gagal Memproses Dokumen</p>
                        <p>{{ session('error') }}</p>
                    </div>
                </div>
            @endif

            {{-- Instruksi Operasional --}}
            <div class="mb-8 p-5 bg-brand-50 border border-brand-200 rounded-lg shadow-sm text-brand-900">
                <h4 class="font-semibold mb-3 text-xs border-b border-brand-200 pb-2"><i data-lucide="info"></i> Petunjuk Standardisasi Data:</h4>
                <ol class="list-decimal list-inside space-y-2 text-xs font-medium">
                    <li>Unduh <strong>Template Excel Rasmi</strong> dari tombol di bawah.</li>
                    <li>Jangan mengubah format baris pertama (Header Kolom).</li>
                    <li>Kolom <strong class="text-red-700">Nama Jemaat</strong> dan <strong class="text-red-700">ID Klasis</strong> bersifat mandat/wajib diisi.</li>
                    <li>Pastikan <strong>Kode Jemaat</strong> unik (tidak menduplikasi data yang telah ada di server).</li>
                </ol>
                <div class="mt-4 pt-4 border-t border-brand-200 flex justify-end">
                    <a href="{{ route('admin.jemaat.export', ['template' => 'yes']) }}" class="text-xs font-semibold text-green-800 bg-green-100 border border-green-300 hover:bg-green-200 px-4 py-2 rounded-lg transition flex items-center shadow-sm">
                        <i data-lucide="download"></i> Unduh File Template (.xlsx)
                    </a>
                </div>
            </div>

            {{-- Form Upload Eksekusi --}}
            <form action="{{ route('admin.jemaat.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-8 p-6 border-2 border-dashed border-slate-300 rounded-lg bg-slate-50 text-center hover:bg-slate-100 transition">
                    <i data-lucide="file-spreadsheet" class="text-4xl text-green-600 mb-3 block"></i>
                    <label class="label cursor-pointer">Pilih Atau Seret Dokumen Excel Ke Sini</label>
                    <input type="file" name="import_file" required accept=".xlsx, .xls, .csv" 
                        class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-semibold file:uppercase file:bg-slate-800 file:text-white hover:file:bg-slate-900 cursor-pointer mx-auto max-w-sm">
                </div>

                <div class="flex justify-end pt-4 border-t border-slate-200">
                    <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white font-bold py-3 px-8 rounded-lg text-xs transition shadow-md flex items-center">
                        Eksekusi Migrasi Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection