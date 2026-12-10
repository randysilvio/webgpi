@extends('layouts.app')

@section('title', 'Pusat Verifikasi Otorisasi Dokumen')

@section('content')
    <div class="mb-6">
        <h2 class="text-xl font-semibold text-slate-900">Pusat Verifikasi Administrasi Dokumen</h2>
        <p class="text-xs text-slate-600 mt-1">Panel otorisasi pengunduhan materi berbayar bagi para Pelayan Firman.</p>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-100 border-b border-slate-200 text-xs text-slate-700 font-bold">
                    <th class="px-6 py-3">No. Register</th>
                    <th class="px-6 py-3">Pemohon (Pendeta)</th>
                    <th class="px-6 py-3">Dokumen Diminta</th>
                    <th class="px-6 py-3 text-center">Bukti Transfer</th>
                    <th class="px-6 py-3 text-center">Tindakan Otorisasi</th>
                </tr>
            </thead>
            <tbody class="text-sm divide-y divide-slate-200">
                @forelse($transaksis as $trx)
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-4 font-mono text-xs font-bold text-slate-800">{{ $trx->nomor_registrasi }}</td>
                        <td class="px-6 py-4 text-xs font-bold text-slate-900">{{ $trx->pendeta->nama_lengkap ?? 'N/A' }}</td>
                        <td class="px-6 py-4 text-xs">{{ $trx->materi->judul_dokumen ?? 'Terhapus' }}</td>
                        <td class="px-6 py-4 text-center">
                            <a href="{{ Storage::url($trx->bukti_transfer_path) }}" target="_blank" class="text-brand-800 hover:underline text-xs font-bold"><i data-lucide="external-link"></i> Periksa Bukti</a>
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($trx->status_pembayaran == 'Menunggu Verifikasi')
                                <form action="{{ route('admin.bursa.transaksi.update', $trx) }}" method="POST" class="flex justify-center gap-2">
                                    @csrf @method('PUT')
                                    <button type="submit" name="status_pembayaran" value="Lunas" class="bg-green-700 hover:bg-green-800 text-white px-3 py-1.5 rounded-lg text-xs font-bold">Sah</button>
                                    <button type="submit" name="status_pembayaran" value="Ditolak" class="bg-red-700 hover:bg-red-800 text-white px-3 py-1.5 rounded-lg text-xs font-bold">Tolak</button>
                                </form>
                            @else
                                <span class="text-xs font-bold {{ $trx->status_pembayaran == 'Lunas' ? 'text-green-700' : 'text-red-700' }}">{{ $trx->status_pembayaran }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">Tidak ada antrean verifikasi.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 bg-slate-50">{{ $transaksis->links() }}</div>
    </div>
@endsection