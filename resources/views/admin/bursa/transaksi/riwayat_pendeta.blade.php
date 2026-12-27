@extends('layouts.app')

@section('title', 'Riwayat Otorisasi Dokumen')

@section('content')
    <div class="mb-6 flex justify-between items-end border-b border-slate-200 pb-4">
        <div>
            <h2 class="page-title">Riwayat Permohonan Dokumen</h2>
            <p class="text-xs text-slate-600 mt-1">Status pengajuan otorisasi pengunduhan dokumen dari Kas Jemaat.</p>
        </div>
        <a href="{{ route('admin.bursa.index') }}" class="btn-primary">
            Kembali ke Katalog
        </a>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-300 text-[13px] text-slate-700 font-semibold">
                    <th class="px-6 py-2.5">No. Register</th>
                    <th class="px-6 py-2.5">Dokumen</th>
                    <th class="px-6 py-2.5">Tanggal Pengajuan</th>
                    <th class="px-6 py-2.5 text-left">Status Berkas</th>
                    <th class="px-6 py-2.5 text-left">Tindakan</th>
                </tr>
            </thead>
            <tbody class="text-sm divide-y divide-slate-200">
                @forelse($transaksis as $trx)
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-2.5 font-mono text-xs font-bold text-slate-800">{{ $trx->nomor_registrasi }}</td>
                        <td class="px-6 py-2.5 text-xs font-bold text-slate-900">{{ $trx->materi->judul_dokumen ?? 'Dokumen Ditarik' }}</td>
                        <td class="px-6 py-2.5 text-xs text-slate-600">{{ $trx->created_at->format('d/m/Y') }}</td>
                        <td class="px-6 py-2.5 text-left">
                            @if($trx->status_pembayaran == 'Lunas')
                                <span class="bg-green-100 text-green-800 border border-green-300 px-2 py-1 rounded-lg text-xs font-bold">Otorisasi Disetujui</span>
                            @elseif($trx->status_pembayaran == 'Ditolak')
                                <span class="bg-red-100 text-red-800 border border-red-300 px-2 py-1 rounded-lg text-xs font-bold">Ditolak</span>
                            @else
                                <span class="bg-yellow-100 text-yellow-800 border border-yellow-300 px-2 py-1 rounded-lg text-xs font-bold">Proses Verifikasi</span>
                            @endif
                        </td>
                        <td class="px-6 py-2.5 text-left">
                            @if($trx->status_pembayaran == 'Lunas' && $trx->materi)
                                <a href="{{ route('admin.bursa.download', $trx->materi) }}" class="btn-primary">Unduh Berkas</a>
                            @else
                                <span class="text-xs text-slate-400">Terkunci</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500 text-sm">Belum ada riwayat permohonan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection