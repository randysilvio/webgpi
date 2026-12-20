@extends('layouts.app')

@section('title', 'Riwayat Otorisasi Dokumen')

@section('content')
    <div class="mb-6 flex justify-between items-end border-b border-slate-200 pb-4">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">Riwayat Permohonan Dokumen</h2>
            <p class="text-xs text-slate-600 mt-1">Status pengajuan otorisasi pengunduhan dokumen dari Kas Jemaat.</p>
        </div>
        <a href="{{ route('admin.bursa.index') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold tracking-wide transition shadow-sm">
            Kembali ke Katalog
        </a>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-100 border-b border-slate-200 text-xs text-slate-700 font-bold">
                    <th class="px-6 py-3">No. Register</th>
                    <th class="px-6 py-3">Dokumen</th>
                    <th class="px-6 py-3">Tanggal Pengajuan</th>
                    <th class="px-6 py-3 text-center">Status Berkas</th>
                    <th class="px-6 py-3 text-center">Tindakan</th>
                </tr>
            </thead>
            <tbody class="text-sm divide-y divide-slate-200">
                @forelse($transaksis as $trx)
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-4 font-mono text-xs font-bold text-slate-800">{{ $trx->nomor_registrasi }}</td>
                        <td class="px-6 py-4 text-xs font-bold text-slate-900">{{ $trx->materi->judul_dokumen ?? 'Dokumen Ditarik' }}</td>
                        <td class="px-6 py-4 text-xs text-slate-600">{{ $trx->created_at->format('d/m/Y') }}</td>
                        <td class="px-6 py-4 text-center">
                            @if($trx->status_pembayaran == 'Lunas')
                                <span class="bg-green-100 text-green-800 border border-green-300 px-2 py-1 rounded-lg text-xs font-bold">Otorisasi Disetujui</span>
                            @elseif($trx->status_pembayaran == 'Ditolak')
                                <span class="bg-red-100 text-red-800 border border-red-300 px-2 py-1 rounded-lg text-xs font-bold">Ditolak</span>
                            @else
                                <span class="bg-yellow-100 text-yellow-800 border border-yellow-300 px-2 py-1 rounded-lg text-xs font-bold">Proses Verifikasi</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($trx->status_pembayaran == 'Lunas' && $trx->materi)
                                <a href="{{ route('admin.bursa.download', $trx->materi) }}" class="bg-brand-800 hover:bg-brand-900 text-white px-3 py-1.5 rounded-lg text-xs font-bold transition"><i data-lucide="download"></i> Unduh Berkas</a>
                            @else
                                <span class="text-xs text-slate-400 italic">Terkunci</span>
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