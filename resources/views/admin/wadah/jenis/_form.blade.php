{{-- Isian jenis wadah. $w = rekaman (null untuk tambah), $kunci = penanda form untuk old(). --}}
@php
    $pakaiOld = old('_form') === $kunci;
    $nilai = fn ($kolom, $bawaan = null) => $pakaiOld ? old($kolom) : ($w->{$kolom} ?? $bawaan);
@endphp
<input type="hidden" name="_form" value="{{ $kunci }}">
<div class="grid sm:grid-cols-2 lg:grid-cols-6 gap-4">
    <div>
        <label class="label">Singkatan</label>
        <input type="text" name="nama_wadah" value="{{ $nilai('nama_wadah') }}" maxlength="50" required class="input uppercase" placeholder="PAR">
    </div>
    <div class="lg:col-span-2">
        <label class="label">Nama lengkap</label>
        <input type="text" name="nama_lengkap" value="{{ $nilai('nama_lengkap') }}" maxlength="150" class="input" placeholder="Persekutuan Anak dan Remaja">
    </div>
    <div>
        <label class="label">Usia (tahun)</label>
        <div class="flex items-center gap-2">
            <input type="number" name="rentang_usia_min" value="{{ $nilai('rentang_usia_min', 0) }}" min="0" max="150" required class="input">
            <span class="text-slate-400">–</span>
            <input type="number" name="rentang_usia_max" value="{{ $nilai('rentang_usia_max', 150) }}" min="0" max="150" required class="input">
        </div>
    </div>
    <div>
        <label class="label">Khusus</label>
        <select name="jenis_kelamin" class="input">
            <option value="">Laki-laki & perempuan</option>
            @foreach(['Perempuan', 'Laki-laki'] as $jk)
                <option value="{{ $jk }}" @selected($nilai('jenis_kelamin') === $jk)>{{ $jk }} saja</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="label">Urutan</label>
        <input type="number" name="urutan" value="{{ $nilai('urutan', 0) }}" min="0" max="999" class="input">
    </div>
    <div class="sm:col-span-2 lg:col-span-5">
        <label class="label">Keterangan / motto</label>
        <input type="text" name="deskripsi" value="{{ $nilai('deskripsi') }}" maxlength="1000" class="input">
    </div>
    <label class="flex items-center gap-2 text-sm text-slate-700 self-end pb-2">
        <input type="checkbox" name="aktif" value="1" @checked($pakaiOld ? old('aktif') : ($w->aktif ?? true)) class="rounded border-slate-300">
        Aktif
    </label>
</div>
@if($pakaiOld && $errors->any())
    <div class="mt-3 text-sm text-rose-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
@endif
