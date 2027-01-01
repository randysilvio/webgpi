@extends('layouts.app')

@section('title', 'Struktur Organisasi')
@section('header-title', 'Struktur Organisasi')

@php
    $judulLingkup = match ($lingkup) {
        'jemaat' => 'Majelis Jemaat '.preg_replace('/^Jemaat\s+/i', '', $jemaat->nama_jemaat),
        'klasis' => 'Majelis Pekerja Klasis '.preg_replace('/^Klasis\s+/i', '', $klasis->nama_klasis),
        default => 'Majelis Pekerja Sinode GPI Papua',
    };
    $param = fn ($tambah = []) => array_filter(['lingkup' => $lingkup, 'klasis_id' => $klasis?->id, 'jemaat_id' => $jemaat?->id] + $tambah);
    $urlCari = ['pegawai' => route('admin.struktur.cari-pegawai', $param()), 'anggota' => route('admin.struktur.cari-warga', $param())];
    $saringan = [
        'pegawai' => ['' => 'Semua'] + match ($lingkup) {
            'jemaat' => ['tugas' => 'Bertugas di sini', 'ibadah' => 'Beribadah di sini'],
            'klasis' => ['klasis' => 'Di klasis ini', 'pendeta' => 'Pendeta', 'pegawai' => 'Pengajar & pegawai'],
            default => ['pendeta' => 'Pendeta', 'pegawai' => 'Pengajar & pegawai'],
        },
        'anggota' => ['' => 'Semua', 'majelis' => 'Penatua, diaken, pengajar', 'sidi' => 'Sudah sidi'],
    ];
@endphp

@section('content')
<div class="space-y-6">
    <div class="page-head">
        <div>
            <h2 class="page-title">{{ $judulLingkup }}</h2>
            <p class="page-sub">Nama, gelar, dan NIPG diambil dari data pegawai/pendeta atau anggota jemaat, lalu otomatis dipakai di kop dan tanda tangan surat.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.struktur.index', ['lingkup' => 'sinode']) }}" class="{{ $lingkup === 'sinode' ? 'btn-primary' : 'btn-light' }} btn-sm">Sinode</a>
            @if(\App\Support\Wilayah::klasisId() || $klasis)
                <a href="{{ route('admin.struktur.index', ['lingkup' => 'klasis', 'klasis_id' => $klasis?->id ?? \App\Support\Wilayah::klasisId()]) }}" class="{{ $lingkup === 'klasis' ? 'btn-primary' : 'btn-light' }} btn-sm">Klasis</a>
            @endif
            @if(\App\Support\Wilayah::jemaatId() || $jemaat)
                <a href="{{ route('admin.struktur.index', ['lingkup' => 'jemaat', 'jemaat_id' => $jemaat?->id ?? \App\Support\Wilayah::jemaatId()]) }}" class="{{ $lingkup === 'jemaat' ? 'btn-primary' : 'btn-light' }} btn-sm">Jemaat</a>
            @endif
            <a href="{{ route('struktur.publik') }}" target="_blank" class="btn-ghost btn-sm">Halaman publik</a>
            @if($perBadan->isNotEmpty())
                @if($bolehUbah)
                    <form method="POST" action="{{ route('admin.struktur.siapkan', $param()) }}">
                        @csrf
                        <button class="btn-light btn-sm" title="Menambah jabatan yang belum ada menurut Tata Gereja. Nama yang sudah diisi tidak berubah.">Lengkapi susunan</button>
                    </form>
                @endif
            @endif
            <a href="{{ route('admin.struktur.cetak', $param(['isi' => 'kosong'])) }}" target="_blank" class="btn-light btn-sm" title="Bagan lengkap dengan ruang kosong untuk nama dan foto.">Template kosong</a>
            <a href="{{ route('admin.struktur.cetak', $param()) }}" target="_blank" class="btn-primary btn-sm">Cetak bagan</a>
        </div>
    </div>

    @if($ganda->isNotEmpty())
        <div class="card card-body border-amber-200 bg-amber-50 text-sm text-amber-800">
            <p class="font-semibold">Ada jabatan ganda yang perlu dirapikan</p>
            <p class="mt-1">{{ $ganda->implode('; ') }}. Ubah, nonaktifkan, atau hapus salah satunya.</p>
        </div>
    @endif

    @if($daftarKlasis->isNotEmpty() || $daftarJemaat->isNotEmpty())
        <form method="GET" class="card card-body flex flex-wrap gap-3 items-end">
            @if($daftarKlasis->isNotEmpty())
                <div>
                    <label class="label">Klasis</label>
                    <select name="klasis_id" class="input" onchange="this.form.lingkup.value = this.value ? 'klasis' : 'sinode'; this.form.jemaat_id && (this.form.jemaat_id.value = ''); this.form.submit()">
                        <option value="">Sinode</option>
                        @foreach($daftarKlasis as $k)<option value="{{ $k->id }}" @selected($klasis?->id == $k->id)>{{ $k->nama_klasis }}</option>@endforeach
                    </select>
                </div>
            @else
                <input type="hidden" name="klasis_id" value="{{ $klasis?->id }}">
            @endif
            @if($daftarJemaat->isNotEmpty())
                <div>
                    <label class="label">Jemaat</label>
                    <select name="jemaat_id" class="input" onchange="this.form.lingkup.value = this.value ? 'jemaat' : 'klasis'; this.form.submit()">
                        <option value="">Klasis</option>
                        @foreach($daftarJemaat as $j)<option value="{{ $j->id }}" @selected($jemaat?->id == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                    </select>
                </div>
            @endif
            <input type="hidden" name="lingkup" value="{{ $lingkup }}">
        </form>
    @endif

    {{-- Periode seluruh susunan, supaya salah tahun tidak perlu dibetulkan per jabatan. --}}
    @php
        $berperiode = $perBadan->toBase()->except(\App\Models\StrukturOrganisasi::BADAN_BENDAHARA)->map(fn ($d) => $d->where('aktif', true)->count())->filter();
        $mulaiBaku = (int) old('mulai', $periodeBaku?->periode_mulai ?? now()->year);
    @endphp
    @if($bolehUbah && $berperiode->isNotEmpty())
        <form method="POST" action="{{ route('admin.struktur.periode', $param()) }}" class="card card-body"
              x-data="{ mulai: {{ $mulaiBaku }}, selesai: {{ (int) old('selesai', $periodeBaku?->periode_selesai ?? $mulaiBaku + \App\Models\StrukturOrganisasi::MASA) }}, bagian: @js((string) old('bagian')), jumlah: @js($berperiode) }"
              @submit="confirm('Ubah periode ' + (bagian ? jumlah[bagian] : Object.values(jumlah).reduce((a, b) => a + b, 0)) + ' jabatan menjadi ' + mulai + '–' + selesai + '? Nama pejabat tidak berubah.') || $event.preventDefault()">
            @csrf @method('PUT')
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="label" for="periode-mulai">Periode mulai</label>
                    <input type="number" id="periode-mulai" name="mulai" x-model.number="mulai" @input="selesai = mulai + {{ \App\Models\StrukturOrganisasi::MASA }}" class="input w-28" min="1950" max="{{ now()->year + 10 }}" required>
                </div>
                <div>
                    <label class="label" for="periode-selesai">Selesai</label>
                    <input type="number" id="periode-selesai" name="selesai" x-model.number="selesai" class="input w-28" min="1950" max="{{ now()->year + 15 }}" required>
                </div>
                <div>
                    <label class="label" for="periode-bagian">Berlaku untuk</label>
                    <select id="periode-bagian" name="bagian" x-model="bagian" class="input">
                        <option value="">Semua jabatan</option>
                        @foreach($berperiode as $kode => $n)<option value="{{ $kode }}">{{ \App\Models\StrukturOrganisasi::BADAN[$lingkup][$kode] ?? $kode }}</option>@endforeach
                    </select>
                </div>
                <button class="btn-primary">Ubah periode</button>
            </div>
            @foreach($errors->periode->all() as $galat)<p class="field-error">{{ $galat }}</p>@endforeach
            <p class="hint">Mengganti periode semua jabatan aktif sekaligus tanpa menghapus nama. Bendahara tidak berperiode, jadi tidak ikut berubah.</p>
        </form>
    @endif

    {{-- Pratinjau kop & penandatangan --}}
    <div class="card">
        <div class="card-head"><h3 class="card-title">Pratinjau kop surat dan penandatangan</h3></div>
        <div class="card-body">
            <div class="bg-white border border-slate-200 rounded-lg p-4 max-w-3xl"><x-kop-surat :kop="$kop" ukuran="kecil" /></div>
            <div class="mt-3 grid sm:grid-cols-2 gap-3 text-sm max-w-3xl">
                <div><span class="text-slate-500">Ketua:</span> <span class="font-medium">{{ $ttd['ketua']->nama ?? 'belum diisi' }}</span>@if($ttd['ketua']?->nipg) <span class="text-slate-500">· NIPG {{ $ttd['ketua']->nipg }}</span>@endif</div>
                <div><span class="text-slate-500">Sekretaris:</span> <span class="font-medium">{{ $ttd['sekretaris']->nama ?? 'belum diisi' }}</span>@if($ttd['sekretaris']?->nipg) <span class="text-slate-500">· NIPG {{ $ttd['sekretaris']->nipg }}</span>@endif</div>
            </div>
        </div>
    </div>

    @foreach(\App\Models\StrukturOrganisasi::BADAN[$lingkup] as $kodeBadan => $namaBadan)
        @php $daftar = $perBadan->get($kodeBadan, collect()); @endphp
        @continue($daftar->isEmpty() && $kodeBadan !== array_key_first(\App\Models\StrukturOrganisasi::BADAN[$lingkup]) && ! $bolehUbah)
        <div class="card" x-data="{ tambah: @js(old('_form') === 'baru-'.$kodeBadan) }">
            <div class="card-head">
                <h3 class="card-title">{{ $namaBadan }}</h3>
                @if($bolehUbah && $kodeBadan !== \App\Models\StrukturOrganisasi::BADAN_KANTOR)
                    <button type="button" class="btn-light btn-sm" @click="tambah = !tambah">Tambah jabatan</button>
                @endif
            </div>

            @if($kodeBadan === \App\Models\StrukturOrganisasi::BADAN_KANTOR)
                <div class="card-body flex flex-wrap items-end gap-3">
                    @foreach($daftar->where('aktif', true)->pluck('bidang')->unique()->filter() as $wilayah)
                        <a href="{{ route('admin.struktur.cetak', $param(['kantor' => $wilayah])) }}" target="_blank" class="btn-light btn-sm">Cetak bagan {{ $wilayah }}</a>
                    @endforeach
                    <a href="{{ route('admin.struktur.cetak', $param(['kantor' => \App\Http\Controllers\Admin\StrukturOrganisasiController::KANTOR_TEMPLAT])) }}" target="_blank" class="btn-light btn-sm">Template kosong kantor</a>
                    @if($bolehUbah)
                        <form method="POST" action="{{ route('admin.struktur.kantor') }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <div>
                                <label class="label">Wilayah kantor baru</label>
                                <input type="text" name="wilayah" value="{{ old('wilayah') }}" class="input" required maxlength="100" placeholder="mis. Papua Selatan">
                                @error('wilayah')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <button class="btn-primary">Tambah kantor</button>
                        </form>
                    @endif
                </div>
            @endif

            @if($daftar->isEmpty())
                <div class="card-body">
                    <p class="text-sm text-slate-500">Belum ada susunan {{ $namaBadan }}.</p>
                    @if($bolehUbah && $kodeBadan === array_key_first(\App\Models\StrukturOrganisasi::BADAN[$lingkup]))
                        <form method="POST" action="{{ route('admin.struktur.siapkan', $param()) }}" class="mt-3 flex flex-wrap items-end gap-2">
                            @csrf
                            <div>
                                <label class="label">Periode mulai</label>
                                <input type="number" name="periode_mulai" value="{{ now()->year }}" class="input w-28" min="1950" max="{{ now()->year + 5 }}">
                            </div>
                            <button class="btn-primary">Siapkan jabatan sesuai Tata Gereja</button>
                        </form>
                    @endif
                </div>
            @else
                <div class="table-wrap">
                    <table class="table-base">
                        <thead><tr><th>Jabatan</th><th>Nama</th><th>NIPG</th><th>Periode</th><th></th></tr></thead>
                            @foreach($daftar as $s)
                            <tbody data-jangkar="jabatan-{{ $s->id }}" x-data="{ ubah: @js(old('_form') === 'ubah-'.$s->id) }">
                                <tr class="{{ $s->aktif ? '' : 'opacity-50' }}">
                                    <td>
                                        <span class="font-medium">{{ $s->jabatan }}</span>
                                        @if($s->bidang)<div class="text-xs text-slate-500">{{ $s->bidang }}</div>@endif
                                        @unless($s->aktif)<span class="badge-netral">Tidak aktif</span>@endunless
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if($s->foto)<img src="{{ $s->foto }}" alt="" class="w-8 h-10 object-cover shrink-0">@endif
                                            <span>{!! $s->nama ? e($s->nama) : '<span class="text-amber-700">belum dipilih</span>' !!}</span>
                                        </div>
                                    </td>
                                    <td class="font-mono text-xs">{{ $s->nipg ?? '-' }}</td>
                                    <td>{{ $s->periode ?? '-' }}</td>
                                    <td class="text-right whitespace-nowrap">
                                        @if($bolehUbah)
                                            <button type="button" class="btn-ghost btn-sm" @click="ubah = !ubah">Ubah</button>
                                            <form method="POST" action="{{ route('admin.struktur.destroy', $s->id) }}" class="inline" onsubmit="return confirm('Hapus jabatan ini dari struktur?')">
                                                @csrf @method('DELETE')
                                                <button class="btn-ghost btn-sm text-rose-700">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @if($bolehUbah)
                                    <tr x-show="ubah" x-cloak>
                                        <td colspan="5" class="bg-slate-50">
                                            <div class="sticky left-4 w-[calc(100vw-4rem)] md:static md:w-auto">@include('admin.struktur._form', ['s' => $s, 'aksi' => route('admin.struktur.update', $s->id), 'metode' => 'PUT', 'kodeBadan' => $kodeBadan])</div>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                            @endforeach
                    </table>
                </div>
            @endif

            @if($bolehUbah)
                <div data-jangkar="baru-{{ $kodeBadan }}">
                <div x-show="tambah" x-cloak class="card-body border-t border-slate-100">
                    @include('admin.struktur._form', ['s' => null, 'aksi' => route('admin.struktur.store', $param()), 'metode' => 'POST', 'kodeBadan' => $kodeBadan])
                </div>
                </div>
            @endif
        </div>
    @endforeach

    <p class="text-xs text-slate-500">Tata Gereja GPI Papua 2022: Ketua dan Sekretaris MPS harus Pendeta; anggota MPS/MPK berusia paling tinggi {{ \App\Models\StrukturOrganisasi::USIA_MAKS }} tahun saat dipilih; masa pelayanan {{ \App\Models\StrukturOrganisasi::MASA }} tahun. Sistem menolak Ketua/Sekretaris MPS bukan pendeta dan memberi peringatan untuk usia dan masa pelayanan.</p>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/pilih-nama.js') }}?v={{ filemtime(public_path('js/pilih-nama.js')) }}"></script>
@endpush
