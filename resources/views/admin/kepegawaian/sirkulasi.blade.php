@extends('layouts.app')

@section('title', 'Sirkulasi Pegawai')

@php
    use App\Support\Sirkulasi;
    $kartu = [
        'pensiun' => 'Usia pensiun', 'lewat' => 'Lewat 4 tahun', 'jatuh_tempo' => 'Masa mutasi (2–4 th)',
        'pra_pensiun' => 'Persiapan pensiun', 'siap_diangkat' => 'Calon siap diangkat', 'belum' => 'Belum 2 tahun',
    ];
@endphp

@section('content')
<div class="space-y-6">
    <div class="page-head flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Sirkulasi Pegawai</h1>
            <p class="page-sub">Peta masa tugas di penempatan sekarang menurut Peraturan Pokok No. 4: mutasi reguler setiap 2–4 tahun kerja, mutasi khusus dengan alasan, pensiun usia 60 tahun.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($siap && ($bolehUsul || $bolehTetapkan))
                <a href="{{ route('admin.kepegawaian.usulan') }}" class="btn-light"><i data-lucide="inbox"></i> Usulan mutasi
                    @if($usulan->count())<span class="badge-peringatan">{{ $usulan->count() }}</span>@endif</a>
            @endif
            <a href="{{ route('admin.kepegawaian.dug') }}" class="btn-light"><i data-lucide="list-ordered"></i> Daftar Urut Golongan</a>
            <a href="{{ route('admin.kepegawaian.sirkulasi.cetak', request()->query()) }}" target="_blank" class="btn-light"><i data-lucide="printer"></i> Cetak</a>
        </div>
    </div>

    @unless($siap)
        <div class="alert alert-warning">Usulan mutasi memerlukan pembaruan database. Jalankan <code>php artisan migrate</code> di server. Peta masa tugas tetap dapat dilihat.</div>
    @endunless

    {{-- Ringkasan: ketuk untuk menyaring --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach($kartu as $kode => $judul)
            @php [$label, $warna] = Sirkulasi::STATUS[$kode]; $aktif = ($filter['status'] ?? null) === $kode; @endphp
            <a href="{{ route('admin.kepegawaian.sirkulasi', array_merge(request()->except('status', 'page'), $aktif ? [] : ['status' => $kode])) }}"
               class="stat block transition {{ $aktif ? 'ring-2 ring-brand-500' : 'hover:border-brand-300' }}">
                <div class="stat-label">{{ $judul }}</div>
                <div class="stat-value {{ ['rose' => 'text-rose-700', 'amber' => 'text-amber-700', 'sky' => 'text-sky-700', 'emerald' => 'text-emerald-700'][$warna] ?? '' }}">{{ $hitung[$kode] ?? 0 }}</div>
            </a>
        @endforeach
    </div>

    {{-- Usulan menunggu keputusan --}}
    @if($usulan->isNotEmpty())
        <div class="card">
            <div class="card-head"><h2 class="card-title">Usulan mutasi menunggu keputusan MPS ({{ $usulan->count() }})</h2></div>
            <div class="table-wrap">
                <table class="table-base">
                    <thead><tr><th>Pegawai</th><th>Jenis</th><th>Dari → Ke</th><th>Diusulkan</th><th class="text-right">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach($usulan as $u)
                            <tr>
                                <td class="font-semibold">{{ $u->pegawai?->nama_lengkap }}</td>
                                <td><span class="badge {{ $u->jenis === 'Khusus' ? 'badge-peringatan' : 'badge-brand' }}">{{ $u->jenis }}</span>@if($u->alasan_khusus)<div class="text-xs text-slate-500">{{ $u->alasan_khusus }}</div>@endif</td>
                                <td class="text-sm">{{ $u->asalTeks() }} <span class="text-slate-400">→</span> <b>{{ $u->tujuanTeks() }}</b></td>
                                <td class="text-xs text-slate-500">{{ $u->pengusul?->name }}<br>{{ $u->created_at->format('d/m/Y') }}</td>
                                <td class="text-right whitespace-nowrap">
                                    @if($bolehTetapkan)
                                        <a href="{{ route('admin.kepegawaian.pegawai.mutasi.create', [$u->pegawai_id, 'usulan' => $u->id]) }}" class="btn-sm btn-primary"><i data-lucide="stamp"></i> Tetapkan SK</a>
                                    @endif
                                    <a href="{{ route('admin.kepegawaian.usulan') }}" class="btn-sm btn-light">Rincian</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Daftar pegawai --}}
    <div class="card">
        <form method="GET" class="card-body flex flex-wrap items-end gap-3 border-b border-slate-100">
            @if(! empty($filter['status']))<input type="hidden" name="status" value="{{ $filter['status'] }}">@endif
            <div class="w-56">
                <label class="label">Cari</label>
                <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" class="input" placeholder="Nama atau NIPG">
            </div>
            <div class="w-48">
                <label class="label">Jenis pegawai</label>
                <select name="jenis" class="input" onchange="this.form.submit()">
                    <option value="">Semua</option>
                    @foreach(\App\Models\Pegawai::JENIS_PEGAWAI as $k => $v)<option value="{{ $k }}" @selected(($filter['jenis'] ?? '') === $k)>{{ $k }}</option>@endforeach
                </select>
            </div>
            @if($klasisList->isNotEmpty())
                <div class="w-56">
                    <label class="label">Klasis</label>
                    <select name="klasis_id" class="input" onchange="this.form.submit()">
                        <option value="">Semua klasis</option>
                        @foreach($klasisList as $id => $nama)<option value="{{ $id }}" @selected(($filter['klasis_id'] ?? null) == $id)>{{ $nama }}</option>@endforeach
                    </select>
                </div>
            @endif
            <label class="flex items-center gap-2 text-sm text-slate-600 pb-2"><input type="checkbox" name="semua" value="1" @checked($filter['semua'] ?? false) onchange="this.form.submit()"> Tampilkan juga pegawai non-organik</label>
            <button class="btn-light btn-sm mb-1">Terapkan</button>
            @if(array_diff_key($filter, ['semua' => 1]))<a href="{{ route('admin.kepegawaian.sirkulasi') }}" class="text-sm text-slate-500 underline mb-2">Hapus saringan</a>@endif
        </form>

        <div class="table-wrap">
            <table class="table-base">
                <thead><tr><th>Pegawai</th><th>Penempatan sekarang</th><th>Sejak</th><th class="text-right">Masa tugas</th><th class="text-right">Usia</th><th>Status sirkulasi</th><th class="text-right">Tindakan</th></tr></thead>
                <tbody>
                    @forelse($daftar as $r)
                        @php $p = $r->pegawai; $a = $r->a; $terbuka = $usulan->firstWhere('pegawai_id', $p->id); @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.kepegawaian.pegawai.show', $p->id) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $p->nama_lengkap }}</a>
                                <div class="text-xs text-slate-500">{{ $p->jenis_pegawai }} · {{ $p->status_kepegawaian }}{{ $p->golongan_terakhir ? ' · Gol. '.$p->golongan_terakhir : '' }}</div>
                            </td>
                            <td class="text-sm">{{ $p->jemaat?->nama_jemaat ?? ($p->klasis ? 'Kantor Klasis' : 'Kantor Sinode') }}@if($p->klasis)<div class="text-xs text-slate-500">Klasis {{ $p->klasis->nama_klasis }}</div>@endif</td>
                            <td class="text-sm whitespace-nowrap">{{ $a->sejak?->format('d/m/Y') ?? '-' }}</td>
                            <td class="text-right whitespace-nowrap font-medium">{{ Sirkulasi::masa($a->bulan) }}</td>
                            <td class="text-right whitespace-nowrap">{{ $a->usia ?? '-' }}@if($a->bulan_ke_pensiun !== null && $a->bulan_ke_pensiun <= 24 && $a->bulan_ke_pensiun > 0)<div class="text-xs text-slate-500">pensiun {{ $a->tanggal_pensiun->format('m/Y') }}</div>@endif</td>
                            <td><span class="badge {{ Sirkulasi::badge($a->warna) }}">{{ $a->label }}</span><div class="text-xs text-slate-500 mt-0.5 max-w-[16rem]">{{ $a->saran }}</div></td>
                            <td class="text-right whitespace-nowrap">
                                @if($terbuka)
                                    <span class="text-xs text-amber-700">Usulan ke {{ $terbuka->tujuanTeks() }}</span>
                                @elseif($a->kode === 'pensiun' && $bolehTetapkan)
                                    <a href="{{ route('admin.kepegawaian.pegawai.mutasi.create', $p->id) }}" class="btn-sm btn-light">Proses {{ $p->statusPurnabakti() }}</a>
                                @elseif($a->boleh_mutasi && $siap && $bolehUsul && ! in_array($a->kode, ['non_organik'], true))
                                    <a href="{{ route('admin.kepegawaian.usulan.create', $p->id) }}" class="btn-sm {{ $a->reguler ? 'btn-primary' : 'btn-light' }}">Usulkan mutasi</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Tidak ada pegawai pada saringan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Kebutuhan formasi --}}
    <div class="card">
        <div class="card-head flex items-center justify-between">
            <h2 class="card-title">Jemaat tanpa pendeta aktif ({{ $tanpaPendeta->count() }})</h2>
            <span class="text-xs text-slate-500">Bahan pertimbangan tujuan mutasi (Pasal 6–7: formasi)</span>
        </div>
        <div class="card-body">
            @forelse($tanpaPendeta->groupBy(fn ($j) => $j->klasis?->nama_klasis ?? 'Tanpa klasis') as $klasis => $jemaat)
                <div class="mb-3">
                    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Klasis {{ $klasis }}</div>
                    <div class="mt-1 flex flex-wrap gap-1.5">
                        @foreach($jemaat as $j)
                            <span class="badge {{ ($j->status_jemaat ?? 'Mandiri') === 'Mandiri' ? 'badge-peringatan' : 'badge-netral' }}">{{ $j->nama_jemaat }}@if(($j->status_jemaat ?? 'Mandiri') !== 'Mandiri') · {{ $j->status_jemaat }}@endif</span>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Semua jemaat di wilayah ini sudah memiliki pendeta aktif.</p>
            @endforelse
        </div>
    </div>

    <p class="text-xs text-slate-500">
        Masa tugas dihitung dari TMT mutasi terakhir yang menempatkan pegawai (atau TMT pegawai bila belum pernah dimutasi).
        Pegawai dalam 12 bulan terakhir sebelum usia pensiun tidak dimutasi reguler (praktik kepegawaian nasional/ASN).
        Calon pegawai: masa percobaan 2–3 tahun (Pasal 7 ayat 3). Usulan diajukan Majelis Pekerja Klasis dan ditetapkan Majelis Pekerja Sinode.
    </p>
</div>
@endsection
