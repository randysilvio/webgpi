@extends('layouts.app')
@section('title', $kegiatan->exists ? 'Ubah Kegiatan Wadah' : 'Catat Kegiatan Wadah')
@section('content')
@php
    $nilai = fn ($k) => old($k, $kegiatan->{$k} instanceof \Carbon\Carbon ? $kegiatan->{$k}->toDateString() : $kegiatan->{$k});
    $tingkatAwal = old('tingkat', $kegiatan->tingkat ?? array_key_last($tingkatPilihan));
@endphp
<div class="max-w-4xl space-y-6">
    <div>
        <a href="{{ route('admin.wadah.kegiatan.index') }}" class="text-sm text-slate-500 hover:text-brand-700 inline-flex items-center gap-1"><i data-lucide="arrow-left"></i> Kegiatan wadah</a>
        <h1 class="text-xl font-semibold text-slate-900 mt-2">{{ $kegiatan->exists ? 'Ubah laporan kegiatan' : 'Catat laporan kegiatan' }}</h1>
    </div>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $kegiatan->exists ? route('admin.wadah.kegiatan.update', $kegiatan) : route('admin.wadah.kegiatan.store') }}"
          class="card card-body space-y-5"
          x-data="{
              wadah: @js((string) $nilai('jenis_wadah_id')),
              tingkat: @js($tingkatAwal),
              klasis: @js((string) ($nilai('klasis_id') ?: ($klasisList->count() === 1 ? $klasisList->first()->id : ''))),
              jemaat: @js((string) ($nilai('jemaat_id') ?: ($jemaatList->count() === 1 ? $jemaatList->first()->id : ''))),
              program: @js((string) $nilai('program_kerja_id')),
              daftar: @js($programList),
              cocok(p) {
                  if (String(p.jenis_wadah_id) !== this.wadah || p.tingkat !== this.tingkat) return false;
                  if (this.tingkat === 'jemaat') return String(p.jemaat_id) === this.jemaat;
                  if (this.tingkat === 'klasis') return String(p.klasis_id) === this.klasis;
                  return true;
              }
          }">
        @csrf
        @if($kegiatan->exists) @method('PUT') @endif

        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="label" for="jenis_wadah_id">Wadah</label>
                <select id="jenis_wadah_id" name="jenis_wadah_id" x-model="wadah" required class="input">
                    <option value="">Pilih wadah</option>
                    @foreach($jenisWadahs as $w)<option value="{{ $w->id }}">{{ $w->nama_wadah }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="label" for="tingkat">Tingkat</label>
                <select id="tingkat" name="tingkat" x-model="tingkat" required class="input">
                    @foreach($tingkatPilihan as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
            </div>
            <div x-show="tingkat === 'klasis'" x-cloak>
                <label class="label" for="klasis_id">Klasis</label>
                <select id="klasis_id" name="klasis_id" x-model="klasis" class="input" :disabled="tingkat !== 'klasis'">
                    <option value="">Pilih klasis</option>
                    @foreach($klasisList as $k)<option value="{{ $k->id }}">{{ $k->nama_klasis }}</option>@endforeach
                </select>
            </div>
            <div x-show="tingkat === 'jemaat'" x-cloak>
                <label class="label" for="jemaat_id">Jemaat</label>
                <select id="jemaat_id" name="jemaat_id" x-model="jemaat" class="input" :disabled="tingkat !== 'jemaat'">
                    @if($jemaatList->count() > 1)<option value="">Pilih jemaat</option>@endif
                    @foreach($jemaatList as $j)<option value="{{ $j->id }}">{{ $j->nama_jemaat }}</option>@endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="label" for="nama_kegiatan">Nama kegiatan</label>
            <input id="nama_kegiatan" type="text" name="nama_kegiatan" value="{{ $nilai('nama_kegiatan') }}" required maxlength="200" class="input" placeholder="Mis. Ibadah padang PAR se-jemaat">
        </div>

        <div class="grid sm:grid-cols-4 gap-4">
            <div>
                <label class="label" for="tanggal_mulai">Tanggal mulai</label>
                <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ $nilai('tanggal_mulai') }}" required max="{{ date('Y-m-d') }}" class="input">
            </div>
            <div>
                <label class="label" for="tanggal_selesai">Tanggal selesai</label>
                <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ $nilai('tanggal_selesai') }}" class="input">
            </div>
            <div>
                <label class="label" for="tempat">Tempat</label>
                <input id="tempat" type="text" name="tempat" value="{{ $nilai('tempat') }}" maxlength="200" class="input">
            </div>
            <div>
                <label class="label" for="jumlah_peserta">Jumlah peserta</label>
                <input id="jumlah_peserta" type="number" name="jumlah_peserta" value="{{ $nilai('jumlah_peserta') }}" min="0" class="input">
            </div>
        </div>

        <div>
            <label class="label" for="program_kerja_id">Bagian dari program kerja (opsional)</label>
            <select id="program_kerja_id" name="program_kerja_id" x-model="program" class="input">
                <option value="">Tidak terkait program</option>
                <template x-for="p in daftar.filter(p => cocok(p))" :key="p.id">
                    <option :value="String(p.id)" x-text="p.nama_program + ' (' + p.tahun_program + ')'" :selected="String(p.id) === program"></option>
                </template>
            </select>
            <p class="mt-1 text-xs text-slate-500">Hanya program wadah dan unit yang sama. Program berstatus Direncanakan otomatis menjadi Sedang Berjalan.</p>
        </div>

        <div>
            <label class="label" for="ringkasan">Ringkasan pelaksanaan</label>
            <textarea id="ringkasan" name="ringkasan" rows="5" maxlength="5000" class="input" placeholder="Apa yang dilakukan, hasil, kendala, tindak lanjut">{{ $nilai('ringkasan') }}</textarea>
        </div>

        <div>
            <label class="label" for="dokumen">Dokumen / foto (PDF, JPG, PNG; maks. 5 MB)</label>
            <input id="dokumen" type="file" name="dokumen" accept=".pdf,.jpg,.jpeg,.png" class="input py-1.5 text-xs">
            @if($kegiatan->dokumen_path)<p class="mt-1 text-xs"><a href="{{ Storage::url($kegiatan->dokumen_path) }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">Dokumen saat ini</a> · unggah baru untuk mengganti</p>@endif
        </div>

        @if($errors->any())
            <div class="text-sm text-rose-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
        @endif

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.wadah.kegiatan.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary"><i data-lucide="save"></i> Simpan</button>
        </div>
    </form>
</div>
@endsection
