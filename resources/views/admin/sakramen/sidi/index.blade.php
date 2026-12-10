@extends('layouts.app')

@section('title', 'Sidi')

@section('content')
    <x-admin-index title="Buku sidian" subtitle="Catatan sidian kudus anggota jemaat, termasuk data lama hasil pendataan awal."
        create-route="{{ route('admin.sakramen.sidi.create') }}" create-label="Catat sidian" :pagination="$sidi">
        <x-slot name="actions">
            <a href="{{ route('admin.sakramen.sidi.create', ['lama' => 1]) }}" class="btn-light">Catat data lama</a>
        </x-slot>

        <x-slot name="filters">
            @include('admin.sakramen._filter', ['route' => 'admin.sakramen.sidi.index', 'placeholder' => 'Nama anggota atau nomor akta'])
        </x-slot>

        <x-slot name="tableHead">
            <th class="px-5 py-3">Anggota</th>
            <th class="px-5 py-3">Tanggal &amp; akta</th>
            <th class="px-5 py-3">Pelayanan</th>
            <th class="px-5 py-3 text-right">Aksi</th>
        </x-slot>

        @forelse($sidi as $b)
            <tr class="hover:bg-slate-50/60">
                <x-td>
                    <a href="{{ route('admin.anggota-jemaat.show', $b->anggota_jemaat_id) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $b->anggotaJemaat->nama_lengkap ?? 'Data terhapus' }}</a>
                    <p class="text-xs text-slate-500">{{ $b->anggotaJemaat->jemaat->nama_jemaat ?? '-' }}</p>
                </x-td>
                <x-td>
                    <p>{{ $b->tanggal_sidi?->translatedFormat('d M Y') }}</p>
                    @if($b->no_akta_sidi)
                        <p class="text-xs font-mono text-slate-500">{{ $b->no_akta_sidi }}</p>
                    @else
                        <span class="badge-emas mt-1">Data lama · tanpa akta</span>
                    @endif
                </x-td>
                <x-td>
                    <p>{{ $b->tempat_sidi ?: '-' }}</p>
                    <p class="text-xs text-slate-500">{{ $b->pendeta_pelayan ?: '' }}</p>
                </x-td>
                <x-td class="text-right whitespace-nowrap">
                    <a href="{{ route('admin.sakramen.sidi.cetak', $b->id) }}" target="_blank" class="btn-icon" title="{{ $b->tanpa_akta ? 'Cetak surat keterangan' : 'Cetak surat sidi' }}"><i data-lucide="printer" class="w-4 h-4"></i></a>
                    <a href="{{ route('admin.sakramen.sidi.edit', $b->id) }}" class="btn-icon" title="{{ $b->tanpa_akta ? 'Lengkapi' : 'Ubah' }}"><i data-lucide="pencil" class="w-4 h-4"></i></a>
                    <form action="{{ route('admin.sakramen.sidi.destroy', $b->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus catatan sidian ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-icon hover:!text-rose-600" title="Hapus"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                    </form>
                </x-td>
            </tr>
        @empty
            <tr><td colspan="4" class="empty">Belum ada catatan sidian.</td></tr>
        @endforelse
    </x-admin-index>
@endsection
