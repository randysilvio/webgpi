@extends('layouts.app')

@section('title', 'Ubah Pernikahan')

@section('content')
    <x-admin-form title="Ubah catatan pernikahan" action="{{ route('admin.sakramen.nikah.update', $nikah->id) }}" method="PUT" back-route="{{ route('admin.sakramen.nikah.index') }}">
        <div class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="grid grid-cols-2 gap-6">
                    <div><p class="text-xs text-slate-500">Suami</p><p class="font-semibold text-slate-900">{{ $nikah->suami->nama_lengkap ?? '-' }}</p></div>
                    <div><p class="text-xs text-slate-500">Istri</p><p class="font-semibold text-slate-900">{{ $nikah->istri->nama_lengkap ?? '-' }}</p></div>
                </div>
                @if($nikah->data_lama)
                    <span class="badge-emas">Data lama</span>
                @endif
            </div>
            <p class="hint">Pasangan tidak dapat diubah. Bila salah pasangan, hapus catatan ini lalu catat ulang.</p>
        </div>

        @include('admin.sakramen._rincian', ['jenis' => 'nikah', 'lama' => $nikah->data_lama, 'catatan' => $nikah, 'labelTanggal' => 'Tanggal pemberkatan'])
    </x-admin-form>
@endsection
