@extends('layouts.app')

@section('title', 'Buku Induk Anggota Jemaat')

@section('content')
<div class="space-y-6">

    {{-- HEADER & TOOLS --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Buku Induk Anggota Jemaat</h2>
            <p class="text-xs text-slate-600 mt-1">Pangkalan data registrasi seluruh anggota jemaat (Sidi, Baptis, dan Anak).</p>
        </div>
        <div class="flex flex-wrap gap-2">
            {{-- Formulir kosong --}}
            <a href="{{ route('admin.anggota-jemaat.formulir-kosong') }}" target="_blank" class="bg-white border border-slate-200/80 text-slate-700 px-4 py-2 rounded-2xl text-xs font-bold hover:bg-slate-100 transition flex items-center shadow-halus">
                <i data-lucide="file-text" class="text-red-600"></i> Unduh Blangko Sensus
            </a>

            @can('import anggota jemaat')
            <a href="{{ route('admin.anggota-jemaat.import-form') }}" class="bg-white border border-slate-300 text-slate-700 px-4 py-2 rounded-lg text-xs font-bold hover:bg-slate-100 transition flex items-center">
                <i data-lucide="file-spreadsheet" class="text-green-700"></i> Import Data
            </a>
            @endcan
            @can('export anggota jemaat')
            <a href="{{ route('admin.anggota-jemaat.export', request()->query()) }}" class="bg-white border border-slate-300 text-slate-700 px-4 py-2 rounded-lg text-xs font-bold hover:bg-slate-100 transition flex items-center">
                <i data-lucide="download" class="text-brand-800"></i> Export Data
            </a>
            @endcan
            <a href="{{ route('admin.anggota-jemaat.create') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="user-plus"></i> Registrasi Anggota Baru
            </a>
        </div>
    </div>

    {{-- STATISTIK RINGKAS (di aplikasi HP disembunyikan agar daftar langsung terlihat; angka ada di Beranda) --}}
    <div class="{{ \App\Support\Aplikasi::modeInti() ? 'hidden md:grid' : 'grid' }} grid-cols-2 md:grid-cols-4 gap-4">
        <div class="stat">
            <p class="stat-label">Jiwa dihitung</p>
            <p class="stat-value">{{ number_format($stats->total_dihitung ?? 0) }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ number_format($stats->total_laki ?? 0) }} laki-laki · {{ number_format($stats->total_perempuan ?? 0) }} perempuan</p>
        </div>
        <div class="stat">
            <p class="stat-label">Kepala keluarga dihitung</p>
            <p class="stat-value">{{ number_format($stats->total_kk ?? 0) }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">Tercatat, tidak dihitung</p>
            <p class="stat-value">{{ number_format(($stats->total_tamu ?? 0) + ($stats->total_keluarga_pendeta ?? 0)) }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ number_format($stats->total_tamu ?? 0) }} tamu · {{ number_format($stats->total_keluarga_pendeta ?? 0) }} keluarga pendeta</p>
        </div>
        <div class="stat">
            <p class="stat-label">Seluruh catatan</p>
            <p class="stat-value">{{ number_format($stats->total ?? 0) }}</p>
            <p class="text-xs text-slate-500 mt-1">Termasuk pindah, meninggal, tidak aktif</p>
        </div>
    </div>

    @if(($stats->tamu_lama ?? 0) > 0 && ! request()->boolean('tamu_lama'))
        <div class="alert alert-warning !mb-0 flex flex-wrap items-center justify-between gap-3">
            <span>{{ number_format($stats->tamu_lama) }} jemaat tamu sudah lebih dari {{ \App\Models\AnggotaJemaat::BATAS_TAMU_BULAN }} bulan tercatat. Warga dari gereja lain didata sebagai anggota paling lama {{ \App\Models\AnggotaJemaat::BATAS_TAMU_BULAN }} bulan (PP No. 1 Pasal 3 ayat 6); ubah kategorinya menjadi Anggota bila sudah menetap.</span>
            <a href="{{ route('admin.anggota-jemaat.index', ['tamu_lama' => 1]) }}" class="btn-light btn-sm">Tampilkan</a>
        </div>
    @elseif(request()->boolean('tamu_lama'))
        <div class="alert alert-info !mb-0 flex items-center justify-between gap-3">
            <span>Menampilkan: <strong>jemaat tamu lebih dari {{ \App\Models\AnggotaJemaat::BATAS_TAMU_BULAN }} bulan</strong></span>
            <a href="{{ route('admin.anggota-jemaat.index') }}" class="btn-light btn-sm">Tampilkan semua</a>
        </div>
    @endif

    @if($perlu ?? null)
        <div class="alert alert-info !mb-0 flex items-center justify-between gap-3">
            <span><i data-lucide="{{ \App\Support\Pengingat::JENIS[$perlu][1] }}" class="w-4 h-4 inline"></i> Menampilkan: <strong>{{ \App\Support\Pengingat::JENIS[$perlu][0] }}</strong></span>
            <a href="{{ route('admin.anggota-jemaat.index') }}" class="btn-light btn-sm">Tampilkan semua</a>
        </div>
    @endif

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm">
        <form action="{{ route('admin.anggota-jemaat.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-6 gap-4">
            @if($perlu ?? null)<input type="hidden" name="perlu" value="{{ $perlu }}">@endif
            
            @if(Auth::user()->hasAnyRole(['Super Admin', 'Admin Bidang 3', 'Admin Klasis']))
                <select name="klasis_id" class="input w-full font-bold" onchange="this.form.submit()">
                    <option value="">-- Semua Klasis --</option>
                    @foreach($klasisFilterOptions ?? [] as $id => $nama)
                        <option value="{{ $id }}" {{ request('klasis_id') == $id ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
                
                <select name="jemaat_id" class="input w-full font-bold" onchange="this.form.submit()">
                    <option value="">-- Semua Jemaat --</option>
                    @foreach($jemaatFilterOptions ?? [] as $id => $nama)
                        <option value="{{ $id }}" {{ request('jemaat_id') == $id ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
            @endif

            <select name="status_keanggotaan" class="input w-full font-bold" onchange="this.form.submit()">
                <option value="">-- Semua Status --</option>
                <option value="Aktif" {{ request('status_keanggotaan') == 'Aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="Pindah" {{ request('status_keanggotaan') == 'Pindah' ? 'selected' : '' }}>Pindah Wilayah</option>
                <option value="Keluar" {{ request('status_keanggotaan') == 'Keluar' ? 'selected' : '' }}>Keluar</option>
                <option value="Meninggal" {{ request('status_keanggotaan') == 'Meninggal' ? 'selected' : '' }}>Meninggal Dunia</option>
                <option value="Tidak Aktif" {{ request('status_keanggotaan') == 'Tidak Aktif' ? 'selected' : '' }}>Tidak Aktif</option>
            </select>

            <select name="kategori" class="input w-full" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                @foreach(\App\Models\AnggotaJemaat::KATEGORI as $k)
                    <option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $k === 'Anggota' ? 'Anggota jemaat' : $k }}</option>
                @endforeach
            </select>

            <div class="relative md:col-span-2">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="text-slate-400"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                    class="input pl-10 w-full" 
                    placeholder="Pencarian Nama Anggota atau NIK/Register...">
            </div>

            <button type="submit" class="hidden">Saring</button>
        </form>
    </div>

    {{-- DAFTAR KARTU (HP): satu ketukan membuka data anggota, tanpa geser ke samping --}}
    <div class="md:hidden bg-white border border-slate-200/80 rounded-2xl shadow-halus divide-y divide-slate-100 overflow-hidden">
        @forelse ($anggotaJemaatData as $anggota)
            @php
                $usia = $anggota->tanggal_lahir ? \Carbon\Carbon::parse($anggota->tanggal_lahir)->age.' th' : null;
                $kelasStatus = match($anggota->status_keanggotaan) { 'Aktif' => 'badge-sukses', 'Pindah', 'Keluar' => 'badge-peringatan', 'Meninggal' => 'badge-netral', default => 'badge-bahaya' };
            @endphp
            <a href="{{ route('admin.anggota-jemaat.show', $anggota->id) }}" class="flex items-center gap-3 px-4 py-3 active:bg-slate-50">
                <span class="w-10 h-10 shrink-0 rounded-full grid place-items-center text-sm font-semibold {{ $anggota->jenis_kelamin == 'Laki-laki' ? 'bg-brand-50 text-brand-800' : 'bg-pink-50 text-pink-700' }}">{{ mb_strtoupper(mb_substr($anggota->nama_lengkap, 0, 1)) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-slate-900 truncate">{{ $anggota->nama_lengkap }}</span>
                    <span class="block text-xs text-slate-500 truncate">{{ collect([$anggota->status_dalam_keluarga, $usia, $anggota->sektor_pelayanan])->filter()->implode(' · ') }}</span>
                </span>
                @if($anggota->status_keanggotaan !== 'Aktif')<span class="{{ $kelasStatus }}">{{ $anggota->status_keanggotaan }}</span>@endif
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300 shrink-0"></i>
            </a>
        @empty
            <p class="px-4 py-10 text-center text-sm text-slate-500">Belum ada anggota yang cocok.</p>
        @endforelse
    </div>

    {{-- TABEL DATA --}}
    <div class="hidden md:block bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-xs text-slate-700 font-bold">
                        <th class="px-5 py-3 w-40 text-center">No. Register / NIK</th>
                        <th class="px-5 py-3">Identitas Anggota</th>
                        <th class="px-5 py-3">Organisasi Jemaat</th>
                        <th class="px-5 py-3 text-center">Usia & Kelamin</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-center w-24">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse ($anggotaJemaatData as $anggota)
                        <tr class="hover:bg-slate-50 transition group">
                            <td class="px-5 py-4 text-center">
                                <div class="font-mono text-xs font-semibold text-slate-900">{{ $anggota->nomor_buku_induk ?? 'TIDAK TERDAFTAR' }}</div>
                                <div class="text-xs text-slate-500 font-mono mt-1">NIK: {{ $anggota->nik ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900 text-xs">
                                    <a href="{{ route('admin.anggota-jemaat.show', $anggota->id) }}" class="hover:text-brand-800 transition">{{ $anggota->nama_lengkap }}</a>
                                </div>
                                <div class="text-xs text-slate-500 font-bold mt-1 bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded-lg inline-block">
                                    {{ $anggota->status_dalam_keluarga ?? 'TIDAK DIKETAHUI' }}
                                </div>
                                @if(($anggota->kategori_keanggotaan ?? 'Anggota') !== 'Anggota')
                                    <span class="badge-emas mt-1" title="Tercatat, tidak dihitung dalam jumlah jiwa">{{ $anggota->kategori_keanggotaan }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="text-xs font-bold text-slate-700">{{ $anggota->jemaat->nama_jemaat ?? '-' }}</span>
                                @if(Auth::user()->hasAnyRole(['Super Admin', 'Admin Bidang 3']))
                                    <div class="text-xs text-slate-500 mt-1">{{ $anggota->jemaat->klasis->nama_klasis ?? '-' }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="text-xs font-semibold text-slate-800">{{ $anggota->tanggal_lahir ? \Carbon\Carbon::parse($anggota->tanggal_lahir)->age . ' THN' : '-' }}</div>
                                <div class="text-xs font-bold mt-1 {{ $anggota->jenis_kelamin == 'Laki-laki' ? 'text-brand-800' : 'text-pink-700' }}">
                                    {{ $anggota->jenis_kelamin }}
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center">
                                @php
                                    $statusColor = match($anggota->status_keanggotaan) {
                                        'Aktif' => 'bg-green-100 text-green-800 border-green-300',
                                        'Pindah' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                                        'Keluar' => 'bg-orange-100 text-orange-800 border-orange-300',
                                        'Meninggal' => 'bg-gray-200 text-gray-600 border-gray-400',
                                        default => 'bg-red-100 text-red-800 border-red-300'
                                    };
                                @endphp
                                <span class="px-2 py-0.5 text-xs font-bold rounded-lg border {{ $statusColor }}">
                                    {{ $anggota->status_keanggotaan }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="flex justify-center gap-3">
                                    <a href="{{ route('admin.anggota-jemaat.show', $anggota->id) }}" class="text-slate-400 hover:text-brand-800 transition" title="Buka Detail">
                                        <i data-lucide="folder-open" class="text-xs"></i>
                                    </a>
                                    @can('edit anggota jemaat')
                                    <a href="{{ route('admin.anggota-jemaat.edit', $anggota->id) }}" class="text-slate-400 hover:text-yellow-600 transition" title="Modifikasi Data">
                                        <i data-lucide="pencil" class="text-xs"></i>
                                    </a>
                                    @endcan
                                    @can('delete anggota jemaat')
                                    <form action="{{ route('admin.anggota-jemaat.destroy', $anggota->id) }}" method="POST" onsubmit="return confirm('PERINGATAN: Memusnahkan Data Anggota Jemaat?\n\nSemua riwayat akan hilang. Lanjutkan?');" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-red-700 transition" title="Musnahkan Arsip">
                                            <i data-lucide="trash-2" class="text-xs"></i>
                                        </button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-500 text-xs italic">
                                
                                Pangkalan Data Anggota masih kosong atau tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($anggotaJemaatData->hasPages())
        <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus px-5 py-4">
            {{ $anggotaJemaatData->withQueryString()->links() }}
        </div>
    @endif
</div>
@endsection