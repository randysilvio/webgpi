@extends('layouts.app')

@section('title', 'Migrasi Pangkalan Data Jemaat')

@section('content')
<div class="max-w-2xl mx-auto mt-8">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
        
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <div>
                <h2 class="card-title">Import Basis Data Jemaat</h2>
                <p class="text-[13px] font-medium text-slate-700 mt-1">Sistem migrasi massal menggunakan format Excel / CSV.</p>
            </div>
            <a href="{{ route('admin.jemaat.index') }}" class="text-slate-400 hover:text-red-700 transition" title="Batal & Tutup"><i data-lucide="x" class="text-lg"></i></a>
        </div>

        <div class="p-6 md:p-8">

            {{-- Instruksi Operasional --}}
            <div class="mb-8 p-5 bg-brand-50 border border-brand-200 rounded-lg shadow-sm text-brand-900">
                <h4 class="font-semibold mb-3 text-xs border-b border-brand-200 pb-2">Petunjuk Standardisasi Data:</h4>
                <ol class="list-decimal list-inside space-y-2 text-xs font-medium">
                    <li>Unduh <strong>Template Excel Rasmi</strong> dari tombol di bawah.</li>
                    <li>Jangan mengubah format baris pertama (Header Kolom).</li>
                    <li>Kolom <strong class="text-red-700">Nama Jemaat</strong> wajib diisi; <strong class="text-red-700">Nama Klasis</strong> wajib untuk pengguna sinode (pengguna klasis otomatis ke klasisnya). Jemaat yang namanya sudah ada di klasis yang sama akan diperbarui, bukan digandakan.</li>
                    <li>Pastikan <strong>Kode Jemaat</strong> unik (tidak menduplikasi data yang telah ada di server).</li>
                    <li><strong>Koordinat GPS</strong> (boleh kosong) ditulis lintang, bujur, misalnya -2.9262, 132.2929. Isi <strong>Titik Perkiraan</strong> dengan Ya bila letaknya belum pasti; alamat dan titik perkiraan tidak mengganti yang sudah ada.</li>
                </ol>
                <div class="mt-4 pt-4 border-t border-brand-200 flex justify-end">
                    <a href="{{ route('admin.jemaat.export', ['template' => 'yes']) }}" class="btn-light btn-sm">
                        Unduh File Template (.xlsx)
                    </a>
                </div>
            </div>

            {{-- Form Upload Eksekusi --}}
            <form action="{{ route('admin.jemaat.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-8 ">
                    <label class="label cursor-pointer">Dokumen Excel atau CSV</label>
                    <input type="file" name="import_file" required accept=".xlsx, .xls, .csv" 
                        class="block w-full">
                </div>

                <div class="flex justify-end pt-4 border-t border-slate-200">
                    <button type="submit" class="btn-primary">
                        Eksekusi Migrasi Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection