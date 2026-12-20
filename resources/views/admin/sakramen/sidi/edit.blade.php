@extends('layouts.app')

@section('title', 'Ubah Sidi')

@section('content')
    <x-admin-form title="Ubah catatan sidi" action="{{ route('admin.sakramen.sidi.update', $sidi->id) }}" method="PUT" back-route="{{ route('admin.sakramen.sidi.index') }}">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 border border-slate-200 px-4 py-3">
            <div>
                <p class="text-xs text-slate-500">Anggota</p>
                <p class="font-semibold text-slate-900">{{ $sidi->anggotaJemaat->nama_lengkap ?? '-' }}</p>
            </div>
            @if($sidi->data_lama)
                <span class="badge-emas">Data lama</span>
            @endif
        </div>

        @include('admin.sakramen._rincian', ['jenis' => 'sidi', 'lama' => $sidi->data_lama, 'catatan' => $sidi, 'labelTanggal' => 'Tanggal peneguhan'])
    </x-admin-form>
@endsection
