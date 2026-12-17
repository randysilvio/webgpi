@extends('layouts.app')

@section('title', 'Beranda')
@section('header-title', 'Beranda')

@section('content')
@php
    $u = Auth::user();
    $peran = $u->roles->pluck('name')->first() ?? 'Pengguna';
    $wilayahNama = $u->jemaatTugas->nama_jemaat ?? null
        ? 'Jemaat ' . $u->jemaatTugas->nama_jemaat
        : ($u->klasisTugas->nama_klasis ?? null ? 'Klasis ' . $u->klasisTugas->nama_klasis : 'Sinode GPI Papua');
    $rp = fn ($n) => 'Rp ' . number_format($n ?? 0, 0, ',', '.');
    $jam = (int) now()->format('H');
    $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 19 ? 'Selamat sore' : 'Selamat malam'));
@endphp

<div class="space-y-6">

    {{-- SAMBUTAN --}}
    <div class="page-head !mb-0">
        <div>
            <p class="text-sm text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h2 class="page-title mt-1">{{ $salam }}, {{ \Illuminate\Support\Str::of($u->name)->explode(' ')->first() }}</h2>
            <p class="page-sub">{{ $peran }} &middot; {{ $wilayahNama }}</p>
        </div>
    </div>

    @if($level === 'none')
        <div class="alert alert-warning !mb-0">
            <i data-lucide="triangle-alert" class="w-5 h-5 mt-0.5"></i>
            <span>Akun Anda belum dihubungkan ke klasis atau jemaat, sehingga data wilayah belum dapat ditampilkan. Hubungi Super Admin untuk melengkapi penugasan akun.</span>
        </div>
    @endif

    {{-- STATISTIK --}}
    @if($level !== 'none')
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @if(in_array($level, ['sinode', 'klasis']))
                <div class="stat">
                    <p class="stat-label">Klasis</p>
                    <p class="stat-value">{{ number_format($stats['klasis'], 0, ',', '.') }}</p>
                </div>
                <div class="stat">
                    <p class="stat-label">Jemaat</p>
                    <p class="stat-value">{{ number_format($stats['jemaat'], 0, ',', '.') }}</p>
                </div>
            @endif
            <a href="{{ \App\Support\Akses::boleh('anggota') ? route('admin.anggota-jemaat.index') : '#' }}" class="stat group hover:border-brand-200 transition">
                <p class="stat-label flex items-center justify-between">Jiwa warga <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:text-brand-600"></i></p>
                <p class="stat-value">{{ number_format($stats['anggota'], 0, ',', '.') }}</p>
            </a>
            @if(\App\Support\Akses::boleh('pegawai_lihat'))
                <a href="{{ route('admin.kepegawaian.pegawai.index') }}" class="stat group hover:border-brand-200 transition">
                    <p class="stat-label flex items-center justify-between">Pegawai &amp; pendeta <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:text-brand-600"></i></p>
                    <p class="stat-value">{{ number_format($stats['pegawai'], 0, ',', '.') }}</p>
                </a>
            @endif
            @if(\App\Support\Akses::boleh('aset') && !in_array($level, ['sinode', 'klasis']))
                <a href="{{ route('admin.perbendaharaan.aset.index') }}" class="stat group hover:border-brand-200 transition">
                    <p class="stat-label flex items-center justify-between">Aset tercatat <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:text-brand-600"></i></p>
                    <p class="stat-value">{{ number_format($stats['aset'], 0, ',', '.') }}</p>
                </a>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">

            {{-- KEUANGAN --}}
            @if($keuangan)
                <div class="card">
                    <div class="card-head">
                        <h3 class="card-title">{{ $keuangan['judul'] }}</h3>
                        <a href="{{ route($keuangan['route']) }}" class="text-sm font-medium text-brand-700 hover:text-brand-900">Buka</a>
                    </div>
                    <div class="card-body">
                        @if(isset($keuangan['saldo']))
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                                <div>
                                    <p class="stat-label">Saldo kas</p>
                                    <p class="text-xl font-bold tracking-tight {{ $keuangan['saldo'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ $rp($keuangan['saldo']) }}</p>
                                </div>
                                <div>
                                    <p class="stat-label">Penerimaan bulan ini</p>
                                    <p class="text-xl font-bold tracking-tight text-emerald-700">{{ $rp($keuangan['masuk_bulan_ini']) }}</p>
                                </div>
                                <div>
                                    <p class="stat-label">Pengeluaran bulan ini</p>
                                    <p class="text-xl font-bold tracking-tight text-slate-900">{{ $rp($keuangan['keluar_bulan_ini']) }}</p>
                                </div>
                            </div>
                        @else
                            @php
                                $pPend = $keuangan['target_pendapatan'] > 0 ? min(100, round($keuangan['realisasi_pendapatan'] / $keuangan['target_pendapatan'] * 100)) : 0;
                                $pBel = $keuangan['target_belanja'] > 0 ? min(100, round($keuangan['realisasi_belanja'] / $keuangan['target_belanja'] * 100)) : 0;
                            @endphp
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                @foreach([['Pendapatan', $pPend, 'bg-emerald-600', 'realisasi_pendapatan', 'target_pendapatan'], ['Belanja', $pBel, 'bg-brand-700', 'realisasi_belanja', 'target_belanja']] as [$nama, $persen, $warna, $real, $target])
                                    <div>
                                        <div class="flex items-baseline justify-between">
                                            <span class="text-sm text-slate-600">{{ $nama }}</span>
                                            <span class="text-lg font-bold text-slate-900">{{ $persen }}%</span>
                                        </div>
                                        <div class="h-1.5 bg-slate-100 rounded-full mt-2 overflow-hidden"><div class="h-full {{ $warna }} rounded-full" style="width: {{ $persen }}%"></div></div>
                                        <p class="text-xs text-slate-500 mt-2">{{ $rp($keuangan[$real]) }} dari {{ $rp($keuangan[$target]) }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- PETA --}}
            @if($tampilPeta)
                <div class="card overflow-hidden">
                    <div class="card-head">
                        <h3 class="card-title">Peta pelayanan</h3>
                        <a href="{{ route('admin.dashboard.peta_widget') }}" target="_blank" class="inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:text-brand-900">Layar penuh <i data-lucide="arrow-up-right" class="w-4 h-4"></i></a>
                    </div>
                    <div class="h-80 w-full relative bg-slate-50">
                        <iframe src="{{ route('admin.dashboard.peta_widget') }}" class="w-full h-full border-0 absolute inset-0" loading="lazy" title="Peta pelayanan"></iframe>
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            {{-- PERLU DITINDAKLANJUTI --}}
            @if($tugas->isNotEmpty())
                <div class="card">
                    <div class="card-head"><h3 class="card-title">Perlu ditindaklanjuti</h3></div>
                    <ul class="divide-y divide-slate-100">
                        @foreach($tugas as $t)
                            <li>
                                <a href="{{ $t['url'] }}" class="flex items-center gap-3 px-5 py-3.5 hover:bg-slate-50 transition">
                                    <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 grid place-items-center"><i data-lucide="{{ $t['ikon'] }}" class="w-4 h-4"></i></span>
                                    <span class="flex-1 text-sm text-slate-700">{{ $t['label'] }}</span>
                                    <span class="badge-peringatan">{{ $t['jumlah'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- PENGINGAT PELAYANAN (data warga) --}}
            @if($pengingat->isNotEmpty() || $ulangTahun->isNotEmpty() || $hutNikah->isNotEmpty())
                <div class="card">
                    <div class="card-head"><h3 class="card-title">Pelayanan warga</h3></div>
                    @if($ulangTahun->isNotEmpty() || $hutNikah->isNotEmpty())
                        <div class="px-5 pt-4 pb-2 space-y-2">
                            <p class="text-xs font-semibold text-slate-400">7 hari ke depan</p>
                            @foreach($ulangTahun as $a)
                                <a href="{{ route('admin.anggota-jemaat.show', $a->id) }}" class="flex items-center gap-2 text-sm hover:text-brand-700">
                                    <i data-lucide="cake" class="w-4 h-4 text-pink-600"></i>
                                    <span class="flex-1 truncate">{{ $a->nama_lengkap }}</span>
                                    <span class="text-xs text-slate-500 whitespace-nowrap">{{ $a->hari->isToday() ? 'hari ini' : $a->hari->locale('id')->isoFormat('ddd, D MMM') }} &middot; {{ $a->usia_baru }} th</span>
                                </a>
                            @endforeach
                            @foreach($hutNikah as $n)
                                <div class="flex items-center gap-2 text-sm">
                                    <i data-lucide="heart" class="w-4 h-4 text-rose-600"></i>
                                    <span class="flex-1 truncate">{{ $n->suami->nama_lengkap ?? '-' }} &amp; {{ $n->istri->nama_lengkap ?? '-' }}</span>
                                    <span class="text-xs text-slate-500 whitespace-nowrap">HUT ke-{{ $n->tahun_ke }} &middot; {{ $n->tanggal_nikah->locale('id')->isoFormat('D MMM') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if($pengingat->isNotEmpty())
                        <ul class="divide-y divide-slate-100 border-t border-slate-100 mt-2">
                            @foreach($pengingat as $p)
                                <li>
                                    <a href="{{ $p['url'] }}" class="flex items-center gap-3 px-5 py-3 hover:bg-slate-50 transition">
                                        <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-700 grid place-items-center"><i data-lucide="{{ $p['ikon'] }}" class="w-4 h-4"></i></span>
                                        <span class="flex-1 text-sm text-slate-700">{{ $p['label'] }}</span>
                                        <span class="badge-netral">{{ number_format($p['jumlah'], 0, ',', '.') }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            {{-- AKSI CEPAT --}}
            @if($aksi->isNotEmpty())
                <div class="card">
                    <div class="card-head"><h3 class="card-title">Pintasan</h3></div>
                    <div class="p-2">
                        @foreach($aksi as $a)
                            <a href="{{ route($a['route']) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-slate-700 hover:bg-slate-50 group transition">
                                <i data-lucide="{{ $a['ikon'] }}" class="w-[18px] h-[18px] text-slate-400 group-hover:text-brand-700"></i>
                                <span class="flex-1">{{ $a['label'] }}</span>
                                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300"></i>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- PENSIUN --}}
            @if($pensiunAkanDatang->isNotEmpty())
                <div class="card overflow-hidden">
                    <div class="card-head"><h3 class="card-title">Pensiun dalam 12 bulan</h3></div>
                    <ul class="divide-y divide-slate-100">
                        @foreach($pensiunAkanDatang as $p)
                            <li>
                                <a href="{{ route('admin.kepegawaian.pegawai.show', $p->id) }}" class="flex justify-between items-center gap-3 px-5 py-3 hover:bg-slate-50">
                                    <span class="min-w-0">
                                        <span class="block text-sm font-medium text-slate-900 truncate">{{ $p->nama_lengkap }}</span>
                                        <span class="block text-xs text-slate-500">{{ $p->jenis_pegawai }}</span>
                                    </span>
                                    <span class="badge-netral shrink-0">{{ \Carbon\Carbon::parse($p->tanggal_pensiun)->translatedFormat('M Y') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- POPUP INFORMASI --}}
@if(isset($activePopup) && $activePopup)
<div id="info-popup" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-950/70 backdrop-blur-sm p-4">
    <div class="relative w-full max-w-4xl transition-all duration-300 scale-95 opacity-0" id="popup-content">
        <button onclick="closePopup()" class="absolute -top-3 -right-3 z-50 grid place-items-center h-9 w-9 rounded-full bg-white text-slate-700 shadow-lg hover:bg-slate-100" aria-label="Tutup">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
        <img src="{{ asset('storage/' . $activePopup->gambar_path) }}" alt="{{ $activePopup->judul }}" class="mx-auto max-w-full max-h-[80vh] object-contain rounded-2xl shadow-2xl">
        <p class="mt-3 text-center text-sm font-medium text-white">{{ $activePopup->judul }}</p>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const kunci = 'seen_popup_{{ $activePopup->id }}';
        if (sessionStorage.getItem(kunci)) return;
        const popup = document.getElementById('info-popup');
        const isi = document.getElementById('popup-content');
        popup.classList.remove('hidden');
        popup.classList.add('flex');
        setTimeout(() => isi.classList.remove('scale-95', 'opacity-0'), 50);
        sessionStorage.setItem(kunci, '1');
        popup.addEventListener('click', e => { if (e.target === popup) closePopup(); });
    });

    function closePopup() {
        const popup = document.getElementById('info-popup');
        document.getElementById('popup-content').classList.add('scale-95', 'opacity-0');
        setTimeout(() => { popup.classList.add('hidden'); popup.classList.remove('flex'); }, 250);
    }
</script>
@endif

@endsection
