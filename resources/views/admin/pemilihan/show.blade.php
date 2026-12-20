@extends('layouts.app')

@section('title', 'Pemilihan '.$p->tahun.' · '.($p->jemaat->nama_jemaat ?? ''))

@section('content')
@php
    $urutan = \App\Models\PemilihanMajelis::URUTAN;
    $posisi = array_search($p->tahap, $urutan, true);
    $langkahNama = ['Daftar pemilih', 'Pengesahan MPK', 'Pencalonan', 'Orientasi', 'Pemungutan', 'Hasil', 'Pentahbisan'];
    $jumlahPemilih = $pemilih->where('memenuhi', true)->count();
    $hariKeberatan = \App\Models\PemilihanMajelis::HARI_KEBERATAN;
    $calonAktif = $calon->whereNotIn('status', ['ditolak', 'gugur']);
@endphp
<div class="page-head">
    <div>
        <h2 class="page-title">Pemilihan Penatua & Diaken {{ $p->tahun }} <span class="{{ $p->kelas }} align-middle">{{ $p->label }}</span></h2>
        <p class="page-sub">{{ $p->jemaat->nama_jemaat ?? '' }} · {{ $p->klasis->nama_klasis ?? '' }} · dipilih {{ $p->kuota_penatua }} Penatua dan {{ $p->kuota_diaken }} Diaken</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.pemilihan.cetak', [$p, 'dpt']) }}" target="_blank" class="btn-light btn-sm"><i data-lucide="printer"></i> Daftar pemilih</a>
        @if($calon->isNotEmpty())<a href="{{ route('admin.pemilihan.cetak', [$p, 'calon']) }}" target="_blank" class="btn-light btn-sm"><i data-lucide="printer"></i> Daftar calon</a>@endif
        @if($p->sudah('selesai'))<a href="{{ route('admin.pemilihan.cetak', [$p, 'laporan']) }}" target="_blank" class="btn-light btn-sm"><i data-lucide="printer"></i> Laporan hasil</a>@endif
        <a href="{{ route('admin.pemilihan.index') }}" class="btn-light btn-sm"><i data-lucide="arrow-left"></i></a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-warning mb-4">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

{{-- Penunjuk tahap --}}
<ol class="grid grid-cols-7 gap-1 mb-5 text-center text-xs">
    @foreach($langkahNama as $i => $nama)
        <li class="rounded-lg py-2 px-1 {{ $i < $posisi ? 'bg-emerald-50 text-emerald-800' : ($i === $posisi ? 'bg-brand-800 text-white font-semibold' : 'bg-slate-100 text-slate-500') }}">{{ $i + 1 }}. {{ $nama }}</li>
    @endforeach
</ol>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-5">
    {{-- LANGKAH BERIKUTNYA --}}
    <div class="xl:col-span-2 card border-brand-200">
        <div class="card-body">
            <h3 class="font-semibold text-slate-900 mb-2">Langkah berikutnya</h3>
            @switch($p->tahap)
                @case('dps')
                    <p class="text-sm text-slate-600 mb-3">{{ $jumlahPemilih }} anggota sidi memenuhi syarat, {{ $pemilih->where('memenuhi', false)->count() }} tidak. Periksa daftar di bawah (keberatan/usul perubahan), lalu umumkan pada ibadah Minggu dan tempel 14 hari.</p>
                    @if($jemaatBoleh)
                        @if(! $p->dps_diumumkan)
                            <form method="POST" action="{{ route('admin.pemilihan.langkah', $p) }}" class="flex flex-wrap gap-2 items-end">
                                @csrf <input type="hidden" name="aksi" value="umumkan_dps">
                                <div><label class="label">Tanggal diumumkan</label><input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="input"></div>
                                <button class="btn-primary"><i data-lucide="megaphone"></i> Catat pengumuman DPS</button>
                                <a href="{{ route('admin.pemilihan.cetak', [$p, 'dpt']) }}" target="_blank" class="btn-light">Cetak untuk ditempel</a>
                            </form>
                        @else
                            @php $bisa = $p->dps_diumumkan->copy()->addDays($hariKeberatan); @endphp
                            <p class="text-sm mb-3">Diumumkan {{ $p->dps_diumumkan->translatedFormat('d F Y') }}; masa keberatan sampai {{ $bisa->translatedFormat('d F Y') }}.</p>
                            <form method="POST" action="{{ route('admin.pemilihan.langkah', $p) }}" class="flex gap-2">
                                @csrf <input type="hidden" name="aksi" value="ajukan_dpt">
                                <button class="btn-primary" @disabled(now()->startOfDay()->lt($bisa))><i data-lucide="send"></i> Tetapkan DPT & kirim ke MPK</button>
                            </form>
                            <form method="POST" action="{{ route('admin.pemilihan.dps', $p) }}" class="mt-2">@csrf<button class="text-xs text-brand-800 hover:underline">Perbarui dari data anggota terbaru</button></form>
                        @endif
                    @endif
                    @break

                @case('dpt_diajukan')
                    <p class="text-sm text-slate-600 mb-3">DPT ({{ $jumlahPemilih }} pemilih) ditetapkan Majelis Jemaat {{ optional($p->dpt_ditetapkan)->translatedFormat('d F Y') }} dan menunggu pengesahan MPK.</p>
                    @if($mpkBoleh)
                        <form method="POST" action="{{ route('admin.pemilihan.langkah', $p) }}" class="flex flex-wrap gap-2 items-center" x-data="{ balik: false }">
                            @csrf
                            <button name="aksi" value="sahkan_dpt" class="btn-primary"><i data-lucide="badge-check"></i> Sahkan DPT</button>
                            <button type="button" class="btn-light" @click="balik = ! balik">Kembalikan</button>
                            <div x-show="balik" x-cloak class="flex gap-2 w-full mt-2">
                                <input name="catatan" class="input flex-1" placeholder="Alasan dikembalikan">
                                <button name="aksi" value="kembalikan_dpt" class="btn-light">Kirim</button>
                            </div>
                        </form>
                    @endif
                    @break

                @case('pencalonan')
                    <p class="text-sm text-slate-600 mb-3">Umumkan permintaan calon 2 Minggu berturut-turut; daftar calon diajukan melalui rapat unit pelayanan dalam 14 hari, ditandatangani sekurang-kurangnya {{ $minPengusul }} pemilih, disertai surat kesediaan. Catat calon di tab <b>Calon</b>, lalu umumkan namanya.</p>
                    @if($jemaatBoleh)
                        <form method="POST" action="{{ route('admin.pemilihan.langkah', $p) }}" class="flex flex-wrap gap-2 items-end">
                            @csrf <input type="hidden" name="aksi" value="umumkan_calon">
                            <div><label class="label">Tanggal nama calon diumumkan</label><input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="input"></div>
                            <button class="btn-primary" @disabled($calon->where('status', 'diajukan')->isEmpty())><i data-lucide="megaphone"></i> Umumkan calon ({{ $calon->where('status', 'diajukan')->count() }})</button>
                        </form>
                    @endif
                    @break

                @case('calon')
                    @php $bisa = $p->calon_diumumkan->copy()->addDays($hariKeberatan); @endphp
                    <p class="text-sm text-slate-600 mb-3">Calon wajib mengikuti pekan orientasi 10 hari penuh; centang kehadirannya di tab <b>Calon</b>. Masa keberatan sampai {{ $bisa->translatedFormat('d F Y') }}. Saat ditetapkan, calon yang tidak mengikuti orientasi otomatis gugur.</p>
                    @if($jemaatBoleh)
                        <form method="POST" action="{{ route('admin.pemilihan.langkah', $p) }}">
                            @csrf <input type="hidden" name="aksi" value="tetapkan_calon">
                            <button class="btn-primary" @disabled(now()->startOfDay()->lt($bisa))><i data-lucide="list-checks"></i> Tetapkan daftar calon tetap</button>
                        </form>
                    @endif
                    @break

                @case('pemungutan')
                    <p class="text-sm text-slate-600 mb-3">Pemilihan dalam Sidang Jemaat Luar Biasa (diumumkan 3 Minggu berturut-turut; pemberitahuan ke pemilih 14 hari sebelumnya). Isi perolehan suara di tab <b>Calon</b>, lalu tetapkan hasil.</p>
                    @if($jemaatBoleh)
                        <form method="POST" action="{{ route('admin.pemilihan.langkah', $p) }}">
                            @csrf <input type="hidden" name="aksi" value="tetapkan_hasil">
                            <button class="btn-primary" @disabled(! $p->tanggal_pemilihan)><i data-lucide="trophy"></i> Tetapkan hasil</button>
                        </form>
                    @endif
                    @break

                @case('selesai')
                    <p class="text-sm text-slate-600 mb-3">Cetak laporan hasil untuk Majelis Jemaat, tembusan MPK dan MPS (Pasal 10). Pentahbisan pada Minggu III Mei untuk masa bakti 5 tahun.</p>
                    @if($jemaatBoleh)
                        <form method="POST" action="{{ route('admin.pemilihan.langkah', $p) }}" class="flex flex-wrap gap-2 items-end" onsubmit="return confirm('Pejabat baru masuk register Pejabat Gerejawi dan majelis lama menjadi demisioner. Lanjutkan?')">
                            @csrf <input type="hidden" name="aksi" value="tahbiskan">
                            <div><label class="label">Tanggal pentahbisan</label><input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="input"></div>
                            <button class="btn-primary"><i data-lucide="church"></i> Catat pentahbisan</button>
                        </form>
                    @endif
                    @break

                @default
                    <p class="text-sm text-slate-600">Pentahbisan {{ optional($p->tanggal_pentahbisan)->translatedFormat('d F Y') }} sudah dicatat; pejabat baru tercantum di <a class="text-brand-800 underline" href="{{ route('admin.tata-gereja.pejabat.index') }}">Pejabat Gerejawi</a>.</p>
            @endswitch
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h3 class="font-semibold text-slate-900 mb-2">Jadwal baku {{ $p->tahun }}</h3>
            <ul class="text-sm space-y-2">
                @foreach($p->jadwal() as [$nama, $dasar, $target, $realisasi])
                    <li class="flex justify-between gap-2">
                        <span>{{ $nama }}<span class="block text-xs text-slate-400">{{ $dasar }}{{ $target ? ' · '.$target->translatedFormat('d M') : '' }}</span></span>
                        <span class="text-xs whitespace-nowrap {{ $realisasi ? 'text-emerald-700' : 'text-slate-400' }}">{{ $realisasi ? $realisasi->translatedFormat('d M Y') : '–' }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>

<div x-data="{ tab: '{{ in_array($p->tahap, ['dps', 'dpt_diajukan']) ? 'pemilih' : 'calon' }}', cari: '' }">
    <div class="flex gap-1 mb-3">
        <button type="button" @click="tab = 'pemilih'" :class="tab === 'pemilih' ? 'btn-primary' : 'btn-light'" class="btn-sm">Pemilih ({{ $jumlahPemilih }})</button>
        <button type="button" @click="tab = 'calon'" :class="tab === 'calon' ? 'btn-primary' : 'btn-light'" class="btn-sm">Calon ({{ $calonAktif->count() }})</button>
        <button type="button" @click="tab = 'panitia'" :class="tab === 'panitia' ? 'btn-primary' : 'btn-light'" class="btn-sm">Panitia ({{ $panitia->count() }})</button>
        <button type="button" @click="tab = 'riwayat'" :class="tab === 'riwayat' ? 'btn-primary' : 'btn-light'" class="btn-sm">Riwayat</button>
    </div>

    {{-- PEMILIH --}}
    <div x-show="tab === 'pemilih'" class="card overflow-hidden">
        <div class="p-3 border-b border-slate-200"><input type="search" x-model="cari" class="input w-full md:w-80" placeholder="Cari nama…"></div>
        <div class="table-wrap max-h-[36rem] overflow-y-auto">
            <table class="table-base">
                <thead><tr><th>Nama</th><th>Sektor</th><th>Status</th>@if($jemaatBoleh && $p->tahap === 'dps')<th class="text-right">Keberatan / usul perubahan</th>@endif</tr></thead>
                <tbody>
                    @foreach($pemilih as $r)
                        <tr x-show="! cari || @js(mb_strtolower($r->nama)).includes(cari.toLowerCase())">
                            <td class="font-medium">{{ $r->nama }}</td>
                            <td class="text-sm">{{ $r->sektor ?: '–' }}</td>
                            <td>
                                <span class="{{ $r->memenuhi ? 'badge-sukses' : 'badge-netral' }}">{{ $r->memenuhi ? 'Berhak memilih' : 'Tidak memenuhi' }}</span>
                                @if($r->alasan)<div class="text-xs text-slate-500">{{ $r->alasan }}</div>@endif
                            </td>
                            @if($jemaatBoleh && $p->tahap === 'dps')
                                <td class="text-right" x-data="{ buka: false }">
                                    <button type="button" x-show="! buka" @click="buka = true; $nextTick(() => $refs.alasan.focus())" class="btn-ghost btn-sm">{{ $r->memenuhi ? 'Coret' : 'Masukkan' }}</button>
                                    <form x-show="buka" x-cloak method="POST" action="{{ route('admin.pemilihan.pemilih', [$p, $r]) }}" class="flex gap-1 justify-end">
                                        @csrf <input type="hidden" name="memenuhi" value="{{ $r->memenuhi ? 0 : 1 }}">
                                        <input x-ref="alasan" name="alasan" class="input" placeholder="{{ $r->memenuhi ? 'Alasan dicoret (pindah, pidana, …)' : 'Dasar dimasukkan' }}" required>
                                        <button class="btn-primary btn-sm">OK</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- CALON --}}
    <div x-show="tab === 'calon'" x-cloak class="space-y-4">
        @if($jemaatBoleh && $p->tahap === 'pencalonan')
            <form method="POST" action="{{ route('admin.pemilihan.calon', $p) }}" class="card">
                @csrf
                <div class="card-body grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                    <div class="md:col-span-2">
                        <label class="label">Calon (dari DPT)</label>
                        <select name="anggota_jemaat_id" class="input w-full" required>
                            <option value="">— pilih —</option>
                            @foreach($calonPilihan as $r)<option value="{{ $r->anggota_jemaat_id }}">{{ $r->nama }}{{ $r->sektor ? ' · '.$r->sektor : '' }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="label">Jabatan</label><select name="jabatan" class="input w-full"><option>Penatua</option><option>Diaken</option></select></div>
                    <div><label class="label">Jumlah tanda tangan pengusul</label><input type="number" name="jumlah_pengusul" min="{{ $minPengusul }}" value="{{ $minPengusul }}" class="input w-full" required></div>
                    <div>
                        <label class="flex items-center gap-2 text-sm mb-2"><input type="checkbox" name="bersedia" value="1" required> Surat kesediaan ada</label>
                        <button class="btn-primary w-full"><i data-lucide="user-plus"></i> Catat calon</button>
                    </div>
                </div>
            </form>
        @endif

        <form method="POST" action="{{ route('admin.pemilihan.suara', $p) }}" class="card overflow-hidden">
            @csrf
            @php $isiSuara = $jemaatBoleh && $p->tahap === 'pemungutan'; @endphp
            @if($isiSuara)
                <div class="card-body grid grid-cols-1 md:grid-cols-4 gap-3 border-b border-slate-200">
                    <div><label class="label">Tanggal pemilihan</label><input type="date" name="tanggal_pemilihan" value="{{ optional($p->tanggal_pemilihan)->toDateString() ?? now()->toDateString() }}" class="input w-full" required></div>
                    <div><label class="label">Tempat</label><input name="tempat_pemilihan" value="{{ $p->tempat_pemilihan }}" class="input w-full"></div>
                    <div><label class="label">Surat suara sah</label><input type="number" min="0" name="surat_suara_sah" value="{{ $p->surat_suara_sah }}" class="input w-full" required></div>
                    <div><label class="label">Surat suara batal</label><input type="number" min="0" name="surat_suara_batal" value="{{ $p->surat_suara_batal ?? 0 }}" class="input w-full" required></div>
                </div>
            @endif
            <div class="table-wrap">
                <table class="table-base">
                    <thead><tr><th>Calon</th><th>Jabatan</th><th>Sektor</th><th class="text-right">Pengusul</th>@if($p->sudah('calon'))<th>Orientasi</th>@endif<th>Status</th>@if($p->sudah('pemungutan'))<th class="text-right">Suara</th>@endif<th></th></tr></thead>
                    <tbody>
                        @forelse($calon as $c)
                            <tr>
                                <td class="font-medium">{{ $c->nama }}</td>
                                <td>{{ $c->jabatan }}</td>
                                <td class="text-sm">{{ $c->sektor ?: '–' }}</td>
                                <td class="text-right">{{ $c->jumlah_pengusul }}</td>
                                @if($p->sudah('calon'))
                                    <td>
                                        @if($jemaatBoleh && $p->tahap === 'calon' && $c->status === 'diajukan')
                                            <button form="orientasi-{{ $c->id }}" class="{{ $c->orientasi ? 'badge-sukses' : 'badge-netral' }}">{{ $c->orientasi ? '✓ Hadir penuh' : 'Belum' }}</button>
                                        @else
                                            <span class="{{ $c->orientasi ? 'badge-sukses' : 'badge-netral' }}">{{ $c->orientasi ? 'Hadir penuh' : 'Tidak' }}</span>
                                        @endif
                                    </td>
                                @endif
                                <td><span class="{{ $c->kelas }}">{{ $c->label }}</span>@if($c->alasan)<div class="text-xs text-slate-500">{{ $c->alasan }}</div>@endif</td>
                                @if($p->sudah('pemungutan'))
                                    <td class="text-right">
                                        @if($isiSuara && $c->status === 'tetap')
                                            <input type="number" min="0" name="suara[{{ $c->id }}]" value="{{ $c->suara }}" class="input w-24 text-right">
                                        @else
                                            {{ in_array($c->status, ['tetap', 'terpilih', 'tidak_terpilih']) ? $c->suara : '' }}
                                        @endif
                                    </td>
                                @endif
                                <td class="text-right whitespace-nowrap">
                                    @if($jemaatBoleh && in_array($p->tahap, ['pencalonan', 'calon']))
                                        @if($c->status === 'diajukan')
                                            <span x-data="{ t: false }">
                                                <button type="button" class="btn-ghost btn-sm" @click="t = ! t" title="Tolak"><i data-lucide="x"></i></button>
                                                <span x-show="t" x-cloak><input form="tolak-{{ $c->id }}" name="alasan" class="input" placeholder="Alasan (Pasal 7 ayat 6)"><button form="tolak-{{ $c->id }}" class="btn-light btn-sm">Tolak</button></span>
                                            </span>
                                        @elseif($c->status === 'ditolak')
                                            <button form="terima-{{ $c->id }}" class="btn-ghost btn-sm" title="Terima kembali"><i data-lucide="undo-2"></i></button>
                                        @endif
                                        @if($p->tahap === 'pencalonan')
                                            <button form="hapus-{{ $c->id }}" class="btn-ghost btn-sm" title="Hapus (salah input)" onclick="return confirm('Hapus calon ini?')"><i data-lucide="trash-2"></i></button>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-slate-400 py-6">Belum ada calon.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($isiSuara)
                <div class="px-6 py-3 border-t border-slate-200 flex justify-end"><button class="btn-primary"><i data-lucide="save"></i> Simpan perolehan suara</button></div>
            @endif
        </form>

        {{-- Formulir kecil per calon (di luar formulir suara agar tidak bersarang). --}}
        @foreach($calon as $c)
            <form id="orientasi-{{ $c->id }}" method="POST" action="{{ route('admin.pemilihan.calon.ubah', [$p, $c]) }}" class="hidden">@csrf<input type="hidden" name="aksi" value="orientasi"></form>
            <form id="tolak-{{ $c->id }}" method="POST" action="{{ route('admin.pemilihan.calon.ubah', [$p, $c]) }}" class="hidden">@csrf<input type="hidden" name="aksi" value="tolak"></form>
            <form id="terima-{{ $c->id }}" method="POST" action="{{ route('admin.pemilihan.calon.ubah', [$p, $c]) }}" class="hidden">@csrf<input type="hidden" name="aksi" value="terima"></form>
            <form id="hapus-{{ $c->id }}" method="POST" action="{{ route('admin.pemilihan.calon.ubah', [$p, $c]) }}" class="hidden">@csrf<input type="hidden" name="aksi" value="hapus"></form>
        @endforeach
    </div>

    {{-- PANITIA --}}
    <div x-show="tab === 'panitia'" x-cloak class="card">
        <div class="card-body">
            <p class="text-sm text-slate-600 mb-3">Panitia diketuai Ketua Majelis Jemaat ({{ \App\Support\Kop::ttd($p->jemaat)['ketua']->nama ?? 'belum tercatat di Struktur Organisasi' }}), anggota paling banyak 10 orang dengan memperhatikan unsur fungsional, dilantik Minggu II Maret. Anggota panitia yang dicalonkan harus diganti.</p>
            @if($jemaatBoleh && ! $p->sudah('selesai'))
                <form method="POST" action="{{ route('admin.pemilihan.panitia', $p) }}" class="space-y-3">
                    @csrf
                    <select name="panitia[]" multiple size="10" class="input w-full">
                        @foreach($calonPanitia as $a)<option value="{{ $a->id }}" @selected(in_array($a->id, (array) $p->panitia, true))>{{ $a->nama_lengkap }}</option>@endforeach
                    </select>
                    <p class="hint">Tahan Ctrl (atau sentuh lama di ponsel) untuk memilih beberapa nama.</p>
                    <div class="flex gap-2 items-end">
                        <div><label class="label">Tanggal pelantikan</label><input type="date" name="panitia_dilantik" value="{{ optional($p->panitia_dilantik)->toDateString() }}" class="input"></div>
                        <button class="btn-primary">Simpan panitia</button>
                    </div>
                </form>
            @else
                <ul class="text-sm list-disc pl-5">@forelse($panitia as $a)<li>{{ $a->nama_lengkap }}</li>@empty<li class="text-slate-400">Belum diisi.</li>@endforelse</ul>
            @endif
        </div>
    </div>

    {{-- RIWAYAT --}}
    <div x-show="tab === 'riwayat'" x-cloak class="card">
        <div class="card-body">
            <ol class="text-sm space-y-2">
                @foreach(array_reverse((array) $p->riwayat) as $r)
                    <li class="border-l-2 border-slate-200 pl-3">
                        <div class="font-medium">{{ $r['aksi'] }}</div>
                        <div class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($r['pada'])->translatedFormat('d M Y H:i') }} · {{ $r['oleh'] ?? '' }}</div>
                        @if(! empty($r['ket']))<div class="text-xs text-slate-600">{{ $r['ket'] }}</div>@endif
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</div>
@endsection
