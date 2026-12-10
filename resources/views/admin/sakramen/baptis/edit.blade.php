@extends('layouts.app')

@section('title', 'Ubah Baptisan')

@section('content')
    <x-admin-form title="Ubah catatan baptisan" action="{{ route('admin.sakramen.baptis.update', $baptis->id) }}" method="PUT" back-route="{{ route('admin.sakramen.baptis.index') }}">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 border border-slate-200 px-4 py-3">
            <div>
                <p class="text-xs text-slate-500">Anggota</p>
                <p class="font-semibold text-slate-900">{{ $baptis->anggotaJemaat->nama_lengkap ?? '-' }}</p>
            </div>
            @if($baptis->data_lama)
                <span class="badge-emas">Data lama</span>
            @endif
        </div>

        @include('admin.sakramen._rincian', ['jenis' => 'baptis', 'lama' => $baptis->data_lama, 'catatan' => $baptis, 'labelTanggal' => 'Tanggal baptis'])
    </x-admin-form>
@endsection
