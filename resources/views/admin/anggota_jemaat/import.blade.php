@extends('layouts.app')

@section('title', 'Migrasi Pangkalan Data Anggota Jemaat')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<div class="max-w-2xl mx-auto mt-8">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
        
        <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-slate-900 text-sm">Import Buku Induk Anggota</h2>
                <p class="text-xs font-bold text-slate-500 mt-1">Sistem migrasi massal menggunakan format Excel / CSV.</p>
            </div>
            <a href="{{ route('admin.anggota-jemaat.index') }}" class="text-slate-400 hover:text-red-700 transition" title="Batal & Tutup"><i data-lucide="x" class="text-lg"></i></a>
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

            <form action="{{ route('admin.anggota-jemaat.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="space-y-6">
                    
                    {{-- Dropdown Jemaat Select2 --}}
                    <div class="bg-slate-50 p-5 rounded-lg border border-slate-300 shadow-sm">
                        <label class="label">Tentukan Target Jemaat Induk <span class="text-red-600">*</span></label>
                        <select name="jemaat_id" id="select-jemaat" class="input w-full" required>
                            <option value="">-- Ketik untuk Mencari Institusi Jemaat --</option>
                            @foreach($jemaatOptions as $id => $nama)
                                <option value="{{ $id }}">{{ $nama }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-slate-500 mt-2 font-bold">
                            <i data-lucide="info" class="text-brand-800"></i> 
                            Semua baris data dari file Excel akan didaftarkan ke dalam jemaat ini.
                        </p>
                    </div>

                    {{-- Form Upload --}}
                    <div>
                        <label class="label">Dokumen Migrasi (.XLSX / .CSV)</label>
                        <div class="p-6 border-2 border-dashed border-slate-300 rounded-lg bg-white text-center hover:bg-slate-50 transition cursor-pointer relative">
                            <i data-lucide="file-spreadsheet" class="text-4xl text-green-700 mb-3 block pointer-events-none"></i>
                            <input type="file" name="import_file" required accept=".xlsx, .xls, .csv" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <div class="text-xs font-semibold text-slate-700 pointer-events-none">Pilih Atau Seret Dokumen Kesini</div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row justify-between items-center pt-6 border-t border-slate-200 mt-8 gap-4">
                    <a href="{{ route('admin.anggota-jemaat.export', ['template' => 'yes']) }}" class="text-xs font-semibold text-brand-800 hover:text-brand-700 transition flex items-center bg-brand-50 px-4 py-2 rounded-lg border border-brand-200">
                        <i data-lucide="download"></i> Unduh Format Template (Wajib)
                    </a>
                    <button type="submit" class="w-full sm:w-auto bg-brand-800 hover:bg-brand-900 text-white font-bold py-3 px-8 rounded-lg text-xs transition shadow-md flex items-center justify-center">
                        Eksekusi Migrasi Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Script Select2 --}}
@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#select-jemaat').select2({
            placeholder: "-- KETIK NAMA JEMAAT --",
            allowClear: true,
            width: '100%'
        });
    });
</script>
@endpush

{{-- Custom CSS untuk menyelaraskan Select2 dengan gaya Tailwind yang tajam --}}
@push('styles')
<style>
    .select2-container .select2-selection--single {
        height: 42px !important;
        border-color: #d1d5db !important;
        border-radius: 0.25rem !important; /* Rounded biasa (bukan full/lg) */
        display: flex !important;
        align-items: center !important;
        background-color: #ffffff;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__placeholder {
        font-size: 10px;
        text-transform: uppercase;
        font-weight: bold;
        letter-spacing: 0.05em;
        color: #9ca3af;
    }
</style>
@endpush
@endsection