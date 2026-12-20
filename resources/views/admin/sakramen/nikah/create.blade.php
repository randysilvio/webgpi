@extends('layouts.app')

@section('title', 'Catat Pernikahan')

@section('content')
@php($lama = $lama || old('data_lama'))
    <x-admin-form title="Catat peneguhan &amp; pemberkatan nikah" action="{{ route('admin.sakramen.nikah.store') }}" back-route="{{ route('admin.sakramen.nikah.index') }}">
        @include('admin.sakramen._mode', ['route' => 'admin.sakramen.nikah.create', 'params' => array_filter(['anggota' => $anggotaTerpilih])])

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="label">Suami <span class="text-rose-500">*</span></label>
                <select name="suami_id" required class="input pilih-cari">
                    <option value="">Cari nama…</option>
                    @foreach($pria as $p)
                        <option value="{{ $p->id }}" @selected(old('suami_id', $anggotaTerpilih ?? null) == $p->id)>{{ $p->nama_lengkap }} · {{ $p->jemaat->nama_jemaat ?? '-' }}</option>
                    @endforeach
                </select>
                @error('suami_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label">Istri <span class="text-rose-500">*</span></label>
                <select name="istri_id" required class="input pilih-cari">
                    <option value="">Cari nama…</option>
                    @foreach($wanita as $w)
                        <option value="{{ $w->id }}" @selected(old('istri_id', $anggotaTerpilih ?? null) == $w->id)>{{ $w->nama_lengkap }} · {{ $w->jemaat->nama_jemaat ?? '-' }}</option>
                    @endforeach
                </select>
                @error('istri_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <p class="hint md:col-span-2 !mt-0">
                {{ $lama
                    ? 'Anggota berstatus "Menikah" yang belum memiliki catatan nikah. Susunan keluarga tidak diubah.'
                    : 'Anggota aktif yang belum menikah atau sudah tidak terikat perkawinan. Suami menjadi kepala keluarga baru.' }}
            </p>
        </div>

        @include('admin.sakramen._rincian', ['jenis' => 'nikah', 'labelTanggal' => 'Tanggal pemberkatan'])

        @unless($lama)
            <div class="md:w-1/2">
                <label class="label" for="no_kk_baru">Nomor KK baru <span class="font-normal text-slate-400">(opsional)</span></label>
                <input type="text" id="no_kk_baru" name="no_kk_baru" value="{{ old('no_kk_baru') }}" class="input" maxlength="50">
                <p class="hint">Kosongkan untuk dibuatkan kode keluarga sementara.</p>
            </div>
        @endunless
    </x-admin-form>
    @include('admin.sakramen._pilih')
@endsection
