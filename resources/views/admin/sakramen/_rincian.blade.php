{{--
    Rincian pelayanan sakramen (dipakai baptis, sidi, nikah; tambah & ubah).
    Variabel: $jenis ('baptis'|'sidi'|'nikah'), $lama (bool), $catatan (model|null), $labelTanggal.
--}}
@php
    $catatan = $catatan ?? null;
    $nilai = fn ($kolom) => old($kolom, $catatan?->{$kolom});
    $tanggal = old('tanggal_'.$jenis, $catatan?->{'tanggal_'.$jenis}?->format('Y-m-d'));
    $wajib = $lama ? '' : 'required';
    $opsional = $lama ? ' <span class="font-normal text-slate-400">(opsional)</span>' : ' <span class="text-rose-500">*</span>';
    $daftarPendeta = \App\Models\Pegawai::where('jenis_pegawai', 'Pendeta')->orderBy('nama_lengkap')->pluck('nama_lengkap');
@endphp

<input type="hidden" name="data_lama" value="{{ $lama ? 1 : 0 }}">

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label class="label" for="no_akta_{{ $jenis }}">Nomor akta{!! $opsional !!}</label>
        <input type="text" id="no_akta_{{ $jenis }}" name="no_akta_{{ $jenis }}" value="{{ $nilai('no_akta_'.$jenis) }}" class="input" {{ $wajib }} maxlength="100"
               placeholder="{{ $lama ? 'Kosongkan bila akta tidak ada' : 'Contoh: 001/'.strtoupper(substr($jenis, 0, 3)).'/'.now()->year }}">
        @error('no_akta_'.$jenis) <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="tanggal_{{ $jenis }}">{{ $labelTanggal }} <span class="text-rose-500">*</span></label>
        <input type="date" id="tanggal_{{ $jenis }}" name="tanggal_{{ $jenis }}" value="{{ $tanggal }}" max="{{ now()->toDateString() }}" class="input" required>
        @error('tanggal_'.$jenis) <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="tempat_{{ $jenis }}">Tempat / gereja{!! $opsional !!}</label>
        <input type="text" id="tempat_{{ $jenis }}" name="tempat_{{ $jenis }}" value="{{ $nilai('tempat_'.$jenis) }}" class="input" {{ $wajib }} maxlength="150"
               placeholder="{{ $lama ? 'Mis. gereja asal bila dilayani di tempat lain' : 'Nama gedung gereja' }}">
        @error('tempat_'.$jenis) <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label" for="pendeta_pelayan">Pendeta pelayan{!! $opsional !!}</label>
        <input type="text" id="pendeta_pelayan" name="pendeta_pelayan" value="{{ $nilai('pendeta_pelayan') }}" class="input" {{ $wajib }} maxlength="150" list="daftar-pendeta" autocomplete="off">
        <datalist id="daftar-pendeta">
            @foreach($daftarPendeta as $nama)
                <option value="{{ $nama }}">
            @endforeach
        </datalist>
        @error('pendeta_pelayan') <p class="field-error">{{ $message }}</p> @enderror
    </div>
</div>
