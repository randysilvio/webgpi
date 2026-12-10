@extends('layouts.app')

@section('title', 'Catat Baptisan')

@section('content')
@php($lama = request()->boolean('lama') || old('data_lama'))
    <x-admin-form title="Catat baptisan" action="{{ route('admin.sakramen.baptis.store') }}" back-route="{{ route('admin.sakramen.baptis.index') }}">
        @include('admin.sakramen._mode', ['route' => 'admin.sakramen.baptis.create', 'params' => array_filter(['anggota' => $anggotaTerpilih])])

        <div>
            <label class="label">Anggota <span class="text-rose-500">*</span></label>
            <select name="anggota_jemaat_id" required class="input pilih-cari">
                <option value="">Cari nama anggota…</option>
                @foreach($anggotaTanpaBaptis as $a)
                    <option value="{{ $a->id }}" @selected(old('anggota_jemaat_id', $anggotaTerpilih ?? null) == $a->id)>{{ $a->nama_lengkap }} · {{ $a->jemaat->nama_jemaat ?? '-' }}{{ $a->tanggal_lahir ? ' · '.\Carbon\Carbon::parse($a->tanggal_lahir)->age.' th' : '' }}</option>
                @endforeach
            </select>
            <p class="hint">Hanya anggota aktif yang belum memiliki catatan baptis.</p>
            @error('anggota_jemaat_id') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        @include('admin.sakramen._rincian', ['jenis' => 'baptis', 'labelTanggal' => 'Tanggal baptis'])
    </x-admin-form>
    @include('admin.sakramen._pilih')
@endsection
