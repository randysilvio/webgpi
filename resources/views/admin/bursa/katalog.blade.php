@extends('layouts.app')

@section('title', 'Pusat Distribusi Dokumen Pelayanan')

@section('content')
    <div class="mb-6 flex justify-between items-end border-b border-slate-200 pb-4">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">Pusat Distribusi Dokumen Bidang 1</h2>
            <p class="text-xs text-slate-600 mt-1">Portal resmi permohonan dan pengunduhan materi khotbah serta liturgi GPI Papua.</p>
        </div>
        <a href="{{ route('admin.bursa.transaksi.index') }}" class="bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-800 px-4 py-2 rounded-lg text-xs font-bold tracking-wide transition shadow-sm">
            <i data-lucide="history"></i> Riwayat Permohonan Saya
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-4 gap-6">
        @forelse($materis as $materi)
            <div class="bg-white border border-slate-200/80 rounded-2xl flex flex-col shadow-halus hover:shadow transition overflow-hidden">
                @if($materi->cover_path)
                    <img src="{{ Storage::url($materi->cover_path) }}" class="h-40 w-full object-cover border-b border-slate-200">
                @else
                    <div class="h-40 w-full bg-slate-100 flex items-center justify-center border-b border-slate-200">
                        <i data-lucide="file-text" class="text-4xl text-slate-300"></i>
                    </div>
                @endif
                
                <div class="p-4 flex-1 flex flex-col">
                    <span class="text-xs font-bold text-brand-800 mb-1">{{ $materi->kategori }}</span>
                    <h3 class="text-sm font-bold text-slate-900 leading-snug mb-2">{{ $materi->judul_dokumen }}</h3>
                    <p class="text-xs text-slate-600 line-clamp-2 mb-4 flex-1">{{ $materi->deskripsi_singkat }}</p>
                    
                    <div class="border-t border-slate-200 pt-3 mt-auto">
                        <p class="text-xs font-bold text-slate-900 mb-3 text-center">
                            {{ $materi->harga_dokumen == 0 ? 'DOKUMEN BEBAS BIAYA (GRATIS)' : 'BIAYA: Rp ' . number_format($materi->harga_dokumen, 0, ',', '.') }}
                        </p>

                        @php $status = $statusPengajuan[$materi->id] ?? null; @endphp
                        @if($materi->harga_dokumen == 0 || $status === 'Lunas')
                            <a href="{{ route('admin.bursa.download', $materi) }}" class="block w-full text-center bg-brand-800 hover:bg-brand-900 text-white py-2 rounded-lg text-xs font-bold tracking-wide transition">
                                <i data-lucide="download"></i> Unduh Dokumen
                            </a>
                        @elseif($status === 'Menunggu Verifikasi')
                            <p class="w-full text-center bg-yellow-50 border border-yellow-200 text-yellow-800 py-2 rounded-lg text-xs font-bold">
                                <i data-lucide="hourglass"></i> Menunggu verifikasi Bidang 1
                            </p>
                        @else
                            @if($status === 'Ditolak')
                                <p class="text-xs text-red-700 font-bold mb-2 text-center">Pengajuan sebelumnya ditolak. Lihat catatan di Permohonan Unduhan, lalu ajukan ulang.</p>
                            @endif
                            <form action="{{ route('admin.bursa.transaksi.store') }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                                @csrf
                                <input type="hidden" name="materi_khotbah_id" value="{{ $materi->id }}">
                                <div>
                                    <label class="label">Unggah Bukti Transfer Kas Jemaat:</label>
                                    <input type="file" name="bukti_transfer" required accept="image/*" class="block w-full text-xs text-slate-700 border border-slate-300 p-1 rounded-lg bg-slate-50">
                                </div>
                                <button type="submit" class="w-full bg-brand-800 hover:bg-brand-900 text-white py-2 rounded-lg text-xs font-bold tracking-wide transition">
                                    <i data-lucide="send"></i> Ajukan Otorisasi
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center text-slate-500 text-sm border border-dashed border-slate-300 bg-slate-50">
                Katalog dokumen belum tersedia.
            </div>
        @endforelse
    </div>
    
    <div class="mt-6">{{ $materis->links() }}</div>
@endsection