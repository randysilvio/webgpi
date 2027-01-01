@extends('layouts.app')

@section('title', 'Impor Data Pegawai')

@section('content')
<div class="max-w-2xl mx-auto mt-8">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
        
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <div>
                <h2 class="card-title">Impor Data Pegawai dan Pendeta</h2>
                <p class="text-[13px] font-medium text-slate-700 mt-1">Beserta suami/istri dan anak, dari berkas Excel.</p>
            </div>
            <a href="{{ route('admin.kepegawaian.pegawai.index') }}" class="text-slate-400 hover:text-red-700 transition" title="Batal & Tutup"><i data-lucide="x" class="text-lg"></i></a>
        </div>

        <div class="p-6 md:p-8">

            {{-- Instruksi Operasional --}}
            <div class="mb-8 p-5 bg-brand-50 border border-brand-200 rounded-lg shadow-sm text-brand-900">
                <h4 class="font-semibold mb-3 text-xs border-b border-brand-200 pb-2">Petunjuk</h4>
                <ol class="list-decimal list-inside space-y-2 text-xs font-medium">
                    <li>Unduh templat, lalu isi lembar <strong>Data</strong> dan <strong>Keluarga</strong>. Jangan mengubah baris judul.</li>
                    <li>Wajib diisi: nama lengkap, jenis pegawai, status kepegawaian, jenis kelamin, dan tanggal lahir.</li>
                    <li>Pegawai yang sudah terdaftar tidak digandakan; hanya kolom yang masih kosong yang dilengkapi.</li>
                    <li>Tanpa NIPG, pegawai mendapat nomor sementara (BELUM-0001) sampai NIPG resminya diisi.</li>
                    <li>Akun login tidak dibuat lewat impor.</li>
                </ol>
                <div class="mt-4 pt-4 border-t border-brand-200 flex justify-end">
                    <a href="{{ route('admin.kepegawaian.pegawai.export', ['template' => 'yes']) }}" class="btn-light btn-sm">
                        Unduh templat (.xlsx)
                    </a>
                </div>
            </div>

            {{-- Form Upload Eksekusi --}}
            <form action="{{ route('admin.kepegawaian.pegawai.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-8 ">
                    <label class="label cursor-pointer">Dokumen Excel atau CSV</label>
                    <input type="file" name="import_file" required accept=".xlsx, .xls, .csv" 
                        class="block w-full">
                </div>

                <div class="flex justify-end pt-4 border-t border-slate-200">
                    <button type="submit" class="btn-primary">
                        Impor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection