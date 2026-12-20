@extends('layouts.app')

@section('title', 'Atestasi')

@section('content')
    <x-admin-index title="Atestasi" subtitle="Surat pindah keanggotaan antar jemaat GPI Papua dan ke gereja lain."
        create-route="{{ route('admin.atestasi.create') }}" create-label="Terbitkan atestasi" :pagination="$data">

        <x-slot name="filters">
            <div class="flex flex-col lg:flex-row lg:items-end gap-4">
                <nav class="flex gap-1 rounded-lg bg-slate-100 p-1 w-fit" aria-label="Arah atestasi">
                    @foreach(['masuk' => 'Masuk', 'keluar' => 'Keluar'] as $nilai => $nama)
                        <a href="{{ route('admin.atestasi.index', ['arah' => $nilai]) }}"
                           class="flex items-center gap-2 rounded-md px-4 py-1.5 text-sm font-medium {{ $arah === $nilai ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                            {{ $nama }}
                            @if($nilai === 'masuk' && $masukMenunggu)<span class="badge-peringatan">{{ $masukMenunggu }}</span>@endif
                        </a>
                    @endforeach
                </nav>
                <form method="GET" class="flex flex-wrap items-end gap-3 flex-1">
                    <input type="hidden" name="arah" value="{{ $arah }}">
                    <div class="w-48">
                        <label class="label">Status</label>
                        <select name="status" class="input" onchange="this.form.submit()">
                            <option value="">Semua status</option>
                            @foreach(\App\Models\Atestasi::STATUS as $nilai => [$nama])
                                <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex-1 min-w-[12rem]">
                        <label class="label">Cari</label>
                        <input type="search" name="cari" value="{{ request('cari') }}" class="input" placeholder="Nama anggota atau nomor surat">
                    </div>
                    <button type="submit" class="btn-light"><i data-lucide="search"></i> Terapkan</button>
                </form>
            </div>
            <p class="mt-3 text-xs text-slate-500">
                {{ $arah === 'masuk' ? 'Surat dari jemaat lain untuk jemaat di wilayah Anda. Terima agar anggota tercatat di jemaat tujuan.' : 'Surat yang diterbitkan jemaat di wilayah Anda.' }}
            </p>
        </x-slot>

        <x-slot name="tableHead">
            <th class="px-5 py-3">Nomor &amp; tanggal</th>
            <th class="px-5 py-3">Anggota</th>
            <th class="px-5 py-3">Dari</th>
            <th class="px-5 py-3">Ke</th>
            <th class="px-5 py-3">Status</th>
            <th class="px-5 py-3 text-right">Aksi</th>
        </x-slot>

        @forelse($data as $a)
            <tr class="hover:bg-slate-50/60">
                <x-td>
                    <p class="font-mono text-xs text-slate-700">{{ $a->nomor_surat }}</p>
                    <p class="text-xs text-slate-500">{{ $a->tanggal_surat->translatedFormat('d M Y') }}</p>
                </x-td>
                <x-td>
                    <p class="font-medium text-slate-900">{{ $a->anggota->first()->nama_lengkap ?? '-' }}</p>
                    @if($a->anggota_count > 1)<p class="text-xs text-slate-500">dan {{ $a->anggota_count - 1 }} anggota keluarga</p>@endif
                </x-td>
                <x-td>
                    <p>{{ $a->jemaatAsal->nama_jemaat ?? '-' }}</p>
                    <p class="text-xs text-slate-500">{{ $a->jemaatAsal->klasis->nama_klasis ?? '' }}</p>
                </x-td>
                <x-td>
                    @if($a->jenis === 'antar_jemaat')
                        <p>{{ $a->jemaatTujuan->nama_jemaat ?? '-' }}</p>
                        <p class="text-xs text-slate-500">{{ $a->jemaatTujuan->klasis->nama_klasis ?? '' }}</p>
                    @else
                        <p>{{ $a->gereja_tujuan }}</p>
                        <p class="text-xs text-slate-500">Di luar GPI Papua</p>
                    @endif
                </x-td>
                <x-td><span class="{{ $a->status_kelas }}">{{ $a->status_label }}</span></x-td>
                <x-td class="text-right">
                    <a href="{{ route('admin.atestasi.show', $a->id) }}" class="btn-light btn-sm">{{ $arah === 'masuk' && $a->status === 'diajukan' ? 'Tinjau' : 'Lihat' }}</a>
                </x-td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-5 py-12 text-center text-sm text-slate-400">
                {{ $arah === 'masuk' ? 'Tidak ada atestasi masuk.' : 'Belum ada atestasi yang diterbitkan.' }}
            </td></tr>
        @endforelse
    </x-admin-index>
@endsection
