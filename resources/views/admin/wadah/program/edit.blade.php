@extends('layouts.app')

@section('title', 'Pembaruan Dokumen Program')

@section('content')
<div class="mb-6 flex flex-col md:flex-row items-start md:items-center justify-between border-b border-slate-200 pb-4">
    <div>
        <h2 class="text-xl font-semibold text-slate-900">Penyuntingan Dokumen Program</h2>
        <p class="text-xs text-slate-600 mt-1">Modifikasi arsip rancangan kegiatan kategorial.</p>
    </div>
    <a href="{{ route('admin.wadah.program.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center mt-3 md:mt-0">
        <i data-lucide="arrow-left"></i> Kembali ke Indeks
    </a>
</div>

<form action="{{ route('admin.wadah.program.update', $program->id) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="space-y-6 max-w-5xl mx-auto">

        {{-- INFO READONLY (STRUKTURAL TETAP) --}}
        <div class="bg-slate-100 border border-slate-300 p-5 rounded-lg shadow-sm flex items-start gap-4">
            <i data-lucide="lock" class="text-slate-500 text-2xl mt-1"></i>
            <div>
                <h4 class="text-xs font-semibold text-slate-800 mb-1">Parameter Kedudukan (Bersifat Tetap)</h4>
                <p class="text-xs text-slate-600 leading-relaxed font-bold">
                    Klasifikasi Wadah: <span class="text-brand-800">{{ $program->jenisWadah->nama_wadah }}</span> <br>
                    Hierarki Pelaksanaan: <span class="text-slate-900">{{ strtoupper($program->tingkat) }}</span>
                    @if($program->klasis) <span class="mx-1">|</span> Yurisdiksi Klasis: <span class="text-slate-900">{{ strtoupper($program->klasis->nama_klasis) }}</span> @endif
                    @if($program->jemaat) <span class="mx-1">|</span> Lokal Jemaat: <span class="text-slate-900">{{ strtoupper($program->jemaat->nama_jemaat) }}</span> @endif
                </p>
                <input type="hidden" name="jenis_wadah_id" value="{{ $program->jenis_wadah_id }}">
            </div>
        </div>

        {{-- STATUS & RINCIAN --}}
        <div class="bg-white border border-slate-200/80 p-5 rounded-2xl shadow-halus">
            <h4 class="font-bold text-slate-800 text-sm tracking-wide border-b border-slate-200 pb-2 mb-4">I. Progres & Rincian Teknis Program</h4>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label class="label">Tahun Anggaran Berjalan <span class="text-red-600">*</span></label>
                    <input type="number" name="tahun_program" value="{{ old('tahun_program', $program->tahun_program) }}" required 
                        class="input w-full bg-slate-50 font-mono font-bold">
                </div>
                <div>
                    <label class="label">Indikator Eksekusi (Status) <span class="text-red-600">*</span></label>
                    <select name="status_pelaksanaan" required class="input w-full font-bold">
                        <option value="0" {{ $program->status_pelaksanaan == 0 ? 'selected' : '' }}>Fase Perencanaan</option>
                        <option value="1" {{ $program->status_pelaksanaan == 1 ? 'selected' : '' }}>Eksekusi Sedang Berjalan</option>
                        <option value="2" {{ $program->status_pelaksanaan == 2 ? 'selected' : '' }}>Selesai / Purna</option>
                        <option value="3" {{ $program->status_pelaksanaan == 3 ? 'selected' : '' }}>Ditunda Pelaksanaannya</option>
                        <option value="4" {{ $program->status_pelaksanaan == 4 ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
            </div>

            <div class="space-y-6">
                <div>
                    <label class="label">Nomenklatur Program / Kegiatan <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_program" value="{{ old('nama_program', $program->nama_program) }}" required 
                        class="input w-full bg-slate-50 font-bold">
                </div>

                <div class="bg-brand-50 border border-brand-200 p-4 rounded-lg">
                    <label class="label text-brand-900">Modifikasi Tautan Program Induk Berjenjang</label>
                    <select name="parent_program_id" class="input w-full font-bold">
                        <option value="">-- Bukan Program Turunan (Mandiri) --</option>
                        @foreach($potentialParents as $parent)
                            <option value="{{ $parent->id }}" {{ $program->parent_program_id == $parent->id ? 'selected' : '' }}>
                                [INDUK {{ strtoupper($parent->tingkat) }}] {{ $parent->nama_program }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label">Target / Capaian Output</label>
                    <textarea name="tujuan" rows="2" class="input w-full">{{ old('tujuan', $program->tujuan) }}</textarea>
                </div>

                <div>
                    <label class="label">Deskripsi & Metode Pelaksanaan</label>
                    <textarea name="deskripsi" rows="3" class="input w-full">{{ old('deskripsi', $program->deskripsi) }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-slate-200 pt-4">
                    <div>
                        <label class="label">Unit Penanggung Jawab (PIC)</label>
                        <input type="text" name="penanggung_jawab" value="{{ old('penanggung_jawab', $program->penanggung_jawab) }}" 
                            class="input w-full">
                    </div>
                    <div>
                        <label class="label">Estimasi Kebutuhan Anggaran (RAB)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 font-bold text-xs">Rp</span>
                            <input type="number" name="target_anggaran" value="{{ old('target_anggaran', (int)$program->target_anggaran) }}" 
                                class="input w-full pl-9 pr-3 font-mono text-right bg-slate-50 font-bold">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Perbarui Rencana Program
            </button>
        </div>

    </div>
</form>
@endsection