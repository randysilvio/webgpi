@extends('layouts.app')

@section('title', 'Pernikahan')

@section('content')
    <x-admin-index title="Buku pernikahan" subtitle="Catatan peneguhan dan pemberkatan nikah, termasuk data lama pasangan yang sudah menikah."
        create-route="{{ route('admin.sakramen.nikah.create') }}" create-label="Catat pernikahan" :pagination="$nikahs">
        <x-slot name="actions">
            <a href="{{ route('admin.sakramen.nikah.create', ['lama' => 1]) }}" class="btn-light">Catat data lama</a>
        </x-slot>

        <x-slot name="filters">
            @include('admin.sakramen._filter', ['route' => 'admin.sakramen.nikah.index', 'placeholder' => 'Nama suami/istri atau nomor akta'])
        </x-slot>

        <x-slot name="tableHead">
            <th class="px-5 py-3">Pasangan</th>
            <th class="px-5 py-3">Tanggal &amp; akta</th>
            <th class="px-5 py-3">Pelayanan</th>
            <th class="px-5 py-3 text-right">Aksi</th>
        </x-slot>

        @forelse($nikahs as $n)
            <tr class="hover:bg-slate-50/60">
                <x-td>
                    <p class="font-medium text-slate-900">{{ $n->suami->nama_lengkap ?? 'Data terhapus' }} <span class="text-slate-400 font-normal">&amp;</span> {{ $n->istri->nama_lengkap ?? 'Data terhapus' }}</p>
                    <p class="text-xs text-slate-500">{{ $n->suami->jemaat->nama_jemaat ?? $n->istri->jemaat->nama_jemaat ?? '-' }}</p>
                </x-td>
                <x-td>
                    <p>{{ $n->tanggal_nikah?->translatedFormat('d M Y') }}</p>
                    @if($n->no_akta_nikah)
                        <p class="text-xs font-mono text-slate-500">{{ $n->no_akta_nikah }}</p>
                    @else
                        <span class="badge-emas mt-1">Data lama · tanpa akta</span>
                    @endif
                </x-td>
                <x-td>
                    <p>{{ $n->tempat_nikah ?: '-' }}</p>
                    <p class="text-xs text-slate-500">{{ $n->pendeta_pelayan ?: '' }}</p>
                </x-td>
                <x-td class="text-right whitespace-nowrap">
                    <a href="{{ route('admin.sakramen.nikah.cetak', $n->id) }}" target="_blank" class="btn-icon" title="{{ $n->tanpa_akta ? 'Cetak surat keterangan' : 'Cetak surat nikah' }}"><i data-lucide="printer" class="w-4 h-4"></i></a>
                    <a href="{{ route('admin.sakramen.nikah.edit', $n->id) }}" class="btn-icon" title="{{ $n->tanpa_akta ? 'Lengkapi' : 'Ubah' }}"><i data-lucide="pencil" class="w-4 h-4"></i></a>
                    <form action="{{ route('admin.sakramen.nikah.destroy', $n->id) }}" method="POST" class="inline"
                          onsubmit="return confirm('{{ $n->data_lama ? 'Hapus catatan data lama ini? Status pernikahan tidak diubah.' : 'Hapus catatan nikah ini? Status kedua pihak akan dikembalikan ke Belum Menikah.' }}')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-icon hover:!text-rose-600" title="Hapus"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                    </form>
                </x-td>
            </tr>
        @empty
            <tr><td colspan="4" class="empty">Belum ada catatan pernikahan.</td></tr>
        @endforelse
    </x-admin-index>
@endsection
