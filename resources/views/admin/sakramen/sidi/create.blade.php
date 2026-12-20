@extends('layouts.app')

@section('title', 'Catat Peneguhan Sidi')

@section('content')
@php($lama = request()->boolean('lama') || old('data_lama'))
    <x-admin-form title="Catat peneguhan sidi" action="{{ route('admin.sakramen.sidi.store') }}" back-route="{{ route('admin.sakramen.sidi.index') }}">
        @include('admin.sakramen._mode', ['route' => 'admin.sakramen.sidi.create', 'params' => array_filter(['anggota' => $anggotaTerpilih])])

        <div>
            <label class="label">Anggota <span class="text-rose-500">*</span></label>
            <select name="anggota_jemaat_id" required class="input pilih-cari">
                <option value="">Cari nama anggota…</option>
                @foreach($anggotaTanpaSidi as $a)
                    @continue(! $lama && ! $a->tanggal_baptis)
                    <option value="{{ $a->id }}" @selected(old('anggota_jemaat_id', $anggotaTerpilih ?? null) == $a->id)>{{ $a->nama_lengkap }} · {{ $a->jemaat->nama_jemaat ?? '-' }}{{ $a->tanggal_lahir ? ' · '.\Carbon\Carbon::parse($a->tanggal_lahir)->age.' th' : '' }}{{ $a->tanggal_baptis ? '' : ' · belum tercatat baptis' }}</option>
                @endforeach
            </select>
            <p class="hint">{{ $lama ? 'Anggota aktif yang belum memiliki catatan sidi.' : 'Anggota aktif yang sudah dibaptis dan belum sidi.' }}</p>
            @error('anggota_jemaat_id') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        @include('admin.sakramen._rincian', ['jenis' => 'sidi', 'labelTanggal' => 'Tanggal peneguhan'])
    </x-admin-form>
    @include('admin.sakramen._pilih')
@endsection
