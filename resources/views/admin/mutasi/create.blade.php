@extends('layouts.app')

@section('title', 'Pencatatan Mutasi Personel')
@section('header-title', 'Kepegawaian & Mutasi')

@php
    use App\Models\MutasiPendeta;
    use App\Support\Sirkulasi;
    $opsi = MutasiPendeta::JENIS + [
        $pegawai->statusPurnabakti() => $pegawai->jenis_pegawai === 'Pendeta' ? 'Emeritus (purnabakti pendeta)' : 'Pensiun',
        'Diberhentikan' => 'Diberhentikan',
        'Keluar' => 'Mengundurkan diri / keluar',
        'Meninggal' => 'Meninggal dunia',
    ];
    $bawaanJenis = old('jenis_mutasi', $usulan?->jenis ?? ($a->kode === 'pensiun' ? $pegawai->statusPurnabakti() : ($a->reguler ? 'Reguler' : 'Khusus')));
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="page-head flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">{{ $usulan ? 'Tetapkan Usulan Mutasi' : 'Catat Surat Mutasi' }}</h1>
            <p class="page-sub">Atas nama <b>{{ $pegawai->nama_lengkap }}</b>. Mutasi diatur dan ditetapkan Majelis Pekerja Sinode (Peraturan Pokok No. 3 dan No. 4 Pasal 10).</p>
        </div>
        <a href="{{ route('admin.kepegawaian.pegawai.show', $pegawai->id) }}" class="btn-light">Kembali</a>
    </div>

    {{-- Status sirkulasi --}}
    <div class="card card-body grid sm:grid-cols-4 gap-4 text-sm">
        <div>
            <div class="text-xs text-slate-500">Penempatan sekarang</div>
            <div class="font-medium">{{ $pegawai->jemaat?->nama_jemaat ?? ($pegawai->klasis ? 'Kantor Klasis' : 'Kantor Sinode') }}</div>
            @if($pegawai->klasis)<div class="text-xs text-slate-500">Klasis {{ preg_replace('/^Klasis\s+/i', '', $pegawai->klasis->nama_klasis) }}</div>@endif
        </div>
        <div>
            <div class="text-xs text-slate-500">Sejak · masa tugas</div>
            <div class="font-medium">{{ $a->sejak?->format('d/m/Y') ?? '-' }} · {{ Sirkulasi::masa($a->bulan) }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Usia · pensiun</div>
            <div class="font-medium">{{ $a->usia ?? '-' }} th · {{ $a->tanggal_pensiun?->format('m/Y') ?? '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">Status sirkulasi</div>
            <span class="badge {{ Sirkulasi::badge($a->warna) }}">{{ $a->label }}</span>
            <div class="text-xs text-slate-500 mt-1">{{ $a->saran }}</div>
        </div>
    </div>

    @if($usulan)
        <div class="alert alert-info">
            <div>Usulan {{ $usulan->pengusul?->name ?? 'MPK' }} ({{ $usulan->created_at->format('d/m/Y') }}): mutasi {{ strtolower($usulan->jenis) }} ke <b>{{ $usulan->tujuanTeks() }}</b>.
                @if($usulan->pertimbangan)<div class="text-sm mt-1 whitespace-pre-line">{{ $usulan->pertimbangan }}</div>@endif</div>
        </div>
    @endif

    <form action="{{ route('admin.mutasi.store', $pegawai->id) }}" method="POST" class="space-y-6"
          x-data="{ jenis: @js($bawaanJenis), klasis: @js((string) old('tujuan_klasis_id', $usulan?->tujuan_klasis_id ?? '')), jemaat: @js((string) old('tujuan_jemaat_id', $usulan?->tujuan_jemaat_id ?? '')),
                    semuaJemaat: @js($jemaatList), kosong: @js($kosong), keluar: @js(MutasiPendeta::JENIS_KELUAR_LAYANAN),
                    get pilihan() { return this.semuaJemaat.filter(j => !this.klasis || String(j.klasis_id) === this.klasis); },
                    get selesai() { return this.keluar.includes(this.jenis); },
                    tmt: @js(old('tanggal_efektif', $usulan?->rencana_tmt?->format('Y-m-d') ?? date('Y-m-d'))), kmj: @js((object) $kmj->all()),
                    get nanti() { return this.tmt > @js(date('Y-m-d')); },
                    get kmjTujuan() { return this.kmj[this.jemaat] || ''; } }">
        @csrf
        @if($usulan)<input type="hidden" name="usulan_mutasi_id" value="{{ $usulan->id }}">@endif

        <div class="card card-body space-y-4">
            <h2 class="card-title">I. Surat Keputusan</h2>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Nomor SK <span class="text-rose-600">*</span></label>
                    <input type="text" name="nomor_sk" value="{{ old('nomor_sk') }}" required class="input font-mono" placeholder="Cth: 001/SK/MPS-GPI/2026">
                    @error('nomor_sk')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Jenis mutasi <span class="text-rose-600">*</span></label>
                    <select name="jenis_mutasi" x-model="jenis" required class="input font-semibold">
                        @foreach($opsi as $nilai => $label)<option value="{{ $nilai }}">{{ $label }}</option>@endforeach
                    </select>
                    @error('jenis_mutasi')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="text-xs text-slate-500 mt-1" x-show="jenis === 'Reguler'">Hanya bila sudah 2 tahun atau lebih di penempatan dan tidak dalam persiapan pensiun.</p>
                </div>
                <div x-show="jenis === 'Khusus'" x-cloak class="md:col-span-2">
                    <label class="label">Alasan mutasi khusus <span class="text-rose-600">*</span></label>
                    <select name="alasan_khusus" class="input" :required="jenis === 'Khusus' && @js($siap)">
                        <option value="">Pilih alasan (Penjelasan Pasal 10 ayat 4)</option>
                        @foreach(config('kepegawaian.alasan_mutasi_khusus') as $al)<option @selected(old('alasan_khusus', $usulan?->alasan_khusus) === $al)>{{ $al }}</option>@endforeach
                    </select>
                    @error('alasan_khusus')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Tanggal SK <span class="text-rose-600">*</span></label>
                    <input type="date" name="tanggal_sk" value="{{ old('tanggal_sk', date('Y-m-d')) }}" required class="input">
                </div>
                <div>
                    <label class="label">TMT (mulai berlaku)</label>
                    <input type="date" name="tanggal_efektif" x-model="tmt" class="input">
                    @if($penempatanSiap)<p class="hint" x-show="nanti" x-cloak>SK menunggu sampai tanggal ini. Penempatan, akun, dan jabatannya baru berubah pada hari itu.</p>@endif
                </div>
            </div>
        </div>

        <div class="card card-body space-y-4" :class="selesai && 'opacity-50'">
            <h2 class="card-title">II. Penempatan tujuan</h2>
            <p class="text-sm text-slate-500" x-show="selesai" x-cloak>Mutasi ini mengakhiri masa tugas; tidak ada penempatan tujuan. Akses login pegawai dicabut otomatis.</p>
            <div class="grid md:grid-cols-2 gap-4" x-show="!selesai">
                <div>
                    <label class="label">Klasis tujuan</label>
                    <select name="tujuan_klasis_id" class="input" x-model="klasis" @change="jemaat = ''">
                        <option value="">Kantor Sinode (pusat)</option>
                        @foreach($klasisList as $k)<option value="{{ $k->id }}">{{ $k->nama_klasis }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Jemaat tujuan</label>
                    <select name="tujuan_jemaat_id" class="input" x-model="jemaat">
                        <option value="">Kantor klasis / tanpa jemaat</option>
                        <template x-for="j in pilihan" :key="j.id">
                            <option :value="String(j.id)" x-text="j.nama_jemaat + (kosong.includes(j.id) ? '  · belum ada pendeta' : '')" :selected="String(j.id) === jemaat"></option>
                        </template>
                    </select>
                    @error('tujuan_jemaat_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        @if($penempatanSiap)
        <div class="card card-body space-y-5" x-show="!selesai || @js($jabatanSemua->isNotEmpty())">
            <h2 class="card-title">III. Jabatan dan tempat beribadah</h2>

            @php $sebut = fn ($d) => $d->map(fn ($s) => trim($s->sebutan().' '.($s->jemaat->nama_jemaat ?? $s->klasis->nama_klasis ?? '')))->implode('; '); @endphp
            @if($jabatanSemua->isNotEmpty())
            <fieldset x-show="selesai || @js($jabatanLama->isNotEmpty())">
                <legend class="label">Jabatannya di bagan saat ini</legend>
                <p class="text-slate-900" x-show="!selesai">{{ $sebut($jabatanLama) }}</p>
                <p class="text-slate-900" x-show="selesai" x-cloak>{{ $sebut($jabatanSemua) }}</p>
                <div class="mt-2 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    @foreach(['1' => 'Akhiri jabatan ini saat SK berlaku', '0' => 'Tetap menjabat sementara'] as $nilai => $label)
                    <label class="flex items-center gap-2"><input type="radio" name="akhiri_jabatan" value="{{ $nilai }}" @checked(old('akhiri_jabatan') === (string) $nilai) :required="selesai || @js($jabatanLama->isNotEmpty())"> {{ $label }}</label>
                    @endforeach
                </div>
                <p class="hint">Bila diakhiri, jabatannya kosong di bagan dan penggantinya dipilih di Struktur Organisasi. Surat tidak lagi memakai namanya.</p>
            </fieldset>
            @endif

            @if($pegawai->jenis_pegawai === 'Pendeta')
            <div x-show="!selesai && jemaat">
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="jadikan_kmj" value="1" class="mt-0.5" @checked(old('jadikan_kmj')) :disabled="selesai || !jemaat || (!!kmjTujuan && !nanti)">
                    <span>Tetapkan juga sebagai Ketua Majelis Jemaat di jemaat tujuan</span></label>
                <p class="hint" x-show="kmjTujuan" x-cloak>KMJ di sana sekarang: <span x-text="kmjTujuan"></span>. Jabatannya harus diakhiri lebih dulu.</p>
                @error('jadikan_kmj')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            @endif

            @if(\App\Models\Pegawai::adaKolomIbadah())
            <div x-show="!selesai" class="md:w-1/2">
                <label class="label" for="tempat_ibadah">Tempat beribadah setelah pindah</label>
                <select id="tempat_ibadah" name="tempat_ibadah" class="input pilih-cari" :disabled="selesai">
                    <option value="">Ikut jemaat tujuan</option>
                    <option value="tetap" @selected(old('tempat_ibadah') === 'tetap')>Tetap: {{ $pegawai->jemaatIbadah->nama_jemaat ?? 'belum dicatat' }}</option>
                    @foreach($klasisList as $k)
                        <optgroup label="{{ $k->nama_klasis }}">
                            @foreach($jemaatList->where('klasis_id', $k->id) as $j)<option value="{{ $j->id }}" @selected(old('tempat_ibadah') === (string) $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                        </optgroup>
                    @endforeach
                </select>
                @include('admin.sakramen._pilih')
                @error('tempat_ibadah')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            @endif
        </div>
        @endif

        <div class="card card-body">
            <label class="label">Keterangan</label>
            <textarea name="keterangan" rows="3" class="input" placeholder="Catatan tambahan (opsional)">{{ old('keterangan') }}</textarea>
            <p class="text-xs text-slate-500 mt-2">Saat SK berlaku: penempatan pegawai dan wilayah akun loginnya diperbarui, keluarga pendeta (kategori "Keluarga Pendeta") ikut pindah ke jemaat tujuan{{ $usulan ? ', dan usulan MPK ditandai ditetapkan' : '' }}.</p>
        </div>

        <div class="flex justify-end pb-6">
            <button type="submit" class="btn-primary"><span x-text="nanti && @js($penempatanSiap) ? 'Simpan, berlaku pada tanggalnya' : 'Simpan dan terapkan mutasi'">Simpan dan terapkan mutasi</span></button>
        </div>
    </form>
</div>
@endsection
