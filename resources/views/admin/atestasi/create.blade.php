@extends('layouts.app')

@section('title', 'Terbitkan Atestasi')

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <a href="{{ route('admin.atestasi.index', ['arah' => 'keluar']) }}" class="text-sm text-slate-500 hover:text-slate-800">Atestasi</a>
        <h1 class="page-title mt-2">Terbitkan atestasi</h1>
        <p class="mt-1 text-sm text-slate-500">Surat pindah keanggotaan. Untuk tujuan di GPI Papua, anggota baru pindah setelah jemaat tujuan menerima surat ini.</p>
    </div>

    @if($peringatanDisiplin)
        <div class="alert alert-warning !mb-0"><i data-lucide="triangle-alert" class="w-5 h-5 mt-0.5"></i><span>{{ $peringatanDisiplin }}</span></div>
    @endif

    @unless($anggota)
        {{-- Langkah 1: pilih anggota --}}
        <form method="GET" action="{{ route('admin.atestasi.create') }}" class="card card-body space-y-4">
            <div>
                <label class="label" for="pilih-anggota">Anggota yang pindah</label>
                <select id="pilih-anggota" name="anggota" class="input" required></select>
                <p class="mt-1 text-xs text-slate-500">Ketik minimal 2 huruf nama atau NIK. Anggota keluarga satu KK dapat disertakan pada langkah berikutnya.</p>
            </div>
            <button type="submit" class="btn-primary">Lanjut</button>
        </form>
        @include('admin.sakramen._pilih')
        @push('scripts')
            <script>
                $(function () {
                    $('#pilih-anggota').select2({
                        width: '100%',
                        placeholder: 'Cari anggota',
                        minimumInputLength: 2,
                        language: { inputTooShort: () => 'Ketik minimal 2 huruf', noResults: () => 'Tidak ditemukan', searching: () => 'Mencari...' },
                        ajax: { url: @js(route('admin.anggota-jemaat.search')), dataType: 'json', delay: 250, data: p => ({ q: p.term }), processResults: d => ({ results: d }) }
                    }).on('select2:select', function () { this.form.submit(); });
                });
            </script>
        @endpush
    @else
        <form method="POST" action="{{ route('admin.atestasi.store') }}" class="space-y-6"
              x-data="{ jenis: @js(old('jenis', 'antar_jemaat')) }">
            @csrf
            <input type="hidden" name="anggota_id" value="{{ $anggota->id }}">

            <div class="card card-body">
                <p class="text-sm font-semibold text-slate-900">Anggota</p>
                <div class="mt-3 flex items-center justify-between gap-4">
                    <div>
                        <p class="font-medium text-slate-900">{{ $anggota->nama_lengkap }}</p>
                        <p class="text-sm text-slate-500">Jemaat {{ preg_replace('/^Jemaat\s+/i', '', $anggota->jemaat->nama_jemaat ?? '-') }} · {{ $anggota->jemaat->klasis->nama_klasis ?? '' }}</p>
                    </div>
                    <a href="{{ route('admin.atestasi.create') }}" class="btn-ghost btn-sm">Ganti</a>
                </div>

                @if($keluarga->isNotEmpty())
                    <div class="mt-5 pt-5 border-t border-slate-100">
                        <p class="text-sm font-medium text-slate-900">Sertakan anggota keluarga {{ $anggota->nomor_kk ? '(KK '.$anggota->nomor_kk.')' : '(No. KK belum ada)' }}</p>
                        <div class="mt-3 space-y-2">
                            @foreach($keluarga as $k)
                                <label class="flex items-center gap-3 text-sm">
                                    <input type="checkbox" name="keluarga[]" value="{{ $k->id }}" class="rounded border-slate-300 text-brand-700"
                                           @checked(in_array($k->id, old('keluarga', [])))>
                                    <span class="text-slate-900">{{ $k->nama_lengkap }}</span>
                                    <span class="text-slate-500">{{ $k->status_dalam_keluarga }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="card card-body space-y-5">
                <div>
                    <p class="label">Tujuan</p>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach(['antar_jemaat' => ['Jemaat GPI Papua', 'Surat Keterangan Pindah (PP No. 1 Pasal 3 ayat 3). Diterima oleh jemaat tujuan lewat sistem ini.'], 'keluar_gpi' => ['Gereja lain', 'Surat Atestasi (PP No. 1 Pasal 3 ayat 4). Keanggotaan di GPI Papua berakhir saat surat terbit.']] as $nilai => [$judul, $ket])
                            <label class="flex gap-3 rounded-lg border p-4 cursor-pointer" :class="jenis === '{{ $nilai }}' ? 'border-brand-600 bg-brand-50/50' : 'border-slate-200'">
                                <input type="radio" name="jenis" value="{{ $nilai }}" x-model="jenis" class="mt-0.5 text-brand-700">
                                <span><span class="block text-sm font-medium text-slate-900">{{ $judul }}</span><span class="block text-xs text-slate-500 mt-0.5">{{ $ket }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div x-show="jenis === 'antar_jemaat'">
                    <label class="label" for="jemaat_tujuan_id">Jemaat tujuan</label>
                    <select id="jemaat_tujuan_id" name="jemaat_tujuan_id" class="input pilih-cari" :disabled="jenis !== 'antar_jemaat'">
                        <option value="">Pilih jemaat</option>
                        @foreach($jemaatTujuan as $klasis => $daftar)
                            <optgroup label="{{ $klasis }}">
                                @foreach($daftar as $j)<option value="{{ $j->id }}" @selected(old('jemaat_tujuan_id') == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('jemaat_tujuan_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div x-show="jenis === 'keluar_gpi'" x-cloak class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="label" for="gereja_tujuan">Nama gereja tujuan</label>
                        <input id="gereja_tujuan" type="text" name="gereja_tujuan" value="{{ old('gereja_tujuan') }}" maxlength="200" class="input" placeholder="Mis. GKI di Tanah Papua Jemaat ..." :disabled="jenis !== 'keluar_gpi'">
                        @error('gereja_tujuan')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label" for="alamat_tujuan">Alamat / kota</label>
                        <input id="alamat_tujuan" type="text" name="alamat_tujuan" value="{{ old('alamat_tujuan') }}" maxlength="255" class="input" :disabled="jenis !== 'keluar_gpi'">
                    </div>
                </div>

                <div class="grid sm:grid-cols-[12rem_1fr] gap-4">
                    <div>
                        <label class="label" for="tanggal_surat">Tanggal surat</label>
                        <input id="tanggal_surat" type="date" name="tanggal_surat" value="{{ old('tanggal_surat', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="input">
                    </div>
                    <div>
                        <label class="label" for="alasan">Alasan pindah <span class="text-slate-400 font-normal">(opsional)</span></label>
                        <input id="alasan" type="text" name="alasan" value="{{ old('alasan') }}" maxlength="1000" class="input" placeholder="Mis. pindah tugas ke Merauke">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.anggota-jemaat.show', $anggota->id) }}" class="btn-ghost">Batal</a>
                <button type="submit" class="btn-primary">Terbitkan surat</button>
            </div>
        </form>
        @include('admin.sakramen._pilih')
    @endunless
</div>
@endsection
