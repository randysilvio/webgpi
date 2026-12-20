@extends('layouts.app')

@section('title', 'Tinjauan Detail Pengguna: ' . $user->name)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    
    {{-- Action Bar --}}
    <div class="flex items-center justify-between mb-6">
        <a href="{{ route('admin.users.index') }}" class="text-slate-500 hover:text-brand-800 font-bold text-xs transition flex items-center">
            <i data-lucide="arrow-left"></i> Indeks Pengguna
        </a>
        <div class="flex gap-2">
            <a href="{{ route('admin.users.edit', $user->id) }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold tracking-wide shadow-sm transition flex items-center">
                <i data-lucide="pencil"></i> Modifikasi Kredensial
            </a>
        </div>
    </div>

    {{-- Kertas Dokumen Profil --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        
        <div class="bg-slate-100 border-b border-slate-200 p-6 md:p-8 flex flex-col md:flex-row items-center gap-6">
            <div class="h-24 w-24 rounded-2xl bg-white border border-slate-200/80 shadow-halus flex items-center justify-center text-4xl font-semibold text-slate-400">
                {{ substr($user->name, 0, 1) }}
            </div>
            <div class="text-center md:text-left flex-grow">
                <h1 class="text-2xl font-semibold text-slate-900">{{ $user->name }}</h1>
                <p class="text-sm font-medium text-slate-600 mt-1">{{ $user->email }}</p>
                <div class="mt-3 flex flex-wrap gap-2 justify-center md:justify-start">
                    @forelse($user->roles as $role)
                        <span class="px-3 py-1 bg-brand-900 text-white text-xs font-bold rounded-lg">{{ $role->name }}</span>
                    @empty
                        <span class="text-xs text-slate-500 border border-slate-300 px-3 py-1 rounded-lg font-bold">Akses Terbatas / Kosong</span>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="p-6 md:p-8 grid grid-cols-1 md:grid-cols-2 gap-8">
            {{-- Panel Administratif --}}
            <div>
                <h3 class="text-xs font-semibold text-slate-500 mb-4 border-b border-slate-200 pb-2">Status Administratif</h3>
                <ul class="space-y-4 text-sm">
                    <li class="flex justify-between items-center border-b border-slate-100 pb-2">
                        <span class="text-slate-500 text-xs font-bold">ID Pangkalan Data</span>
                        <span class="font-mono text-slate-900 font-bold">#USR-{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</span>
                    </li>
                    <li class="flex justify-between items-center border-b border-slate-100 pb-2">
                        <span class="text-slate-500 text-xs font-bold">Validasi Email</span>
                        @if($user->email_verified_at)
                            <span class="text-green-700 font-bold text-xs bg-green-100 px-2 py-1 rounded-lg"><i data-lucide="check"></i> Terverifikasi</span>
                        @else
                            <span class="text-red-600 font-bold text-xs bg-red-100 px-2 py-1 rounded-lg">Belum Verifikasi</span>
                        @endif
                    </li>
                    <li class="flex justify-between items-center border-b border-slate-100 pb-2">
                        <span class="text-slate-500 text-xs font-bold">Tanggal Registrasi</span>
                        <span class="font-bold text-slate-800">{{ $user->created_at->isoFormat('D MMMM YYYY') }}</span>
                    </li>
                    <li class="flex justify-between items-center">
                        <span class="text-slate-500 text-xs font-bold">Update Terakhir</span>
                        <span class="font-bold text-slate-800">{{ $user->updated_at->diffForHumans() }}</span>
                    </li>
                </ul>
            </div>

            {{-- Panel Penugasan --}}
            <div>
                <h3 class="text-xs font-semibold text-slate-500 mb-4 border-b border-slate-200 pb-2">Tautan & Penugasan Wilayah</h3>
                
                @if($user->pegawai || $user->klasis_id || $user->jemaat_id || $user->jenis_wadah_id)
                    <ul class="space-y-4 text-sm">
                        @if($user->pegawai)
                        <li class="bg-brand-50 border border-brand-200 p-3 rounded-lg">
                            <span class="block text-xs font-bold text-brand-800 mb-1">Tautan Induk Kepegawaian</span>
                            <a href="{{ route('admin.kepegawaian.pegawai.show', $user->pegawai->id) }}" class="font-bold text-brand-900 hover:underline">
                                {{ $user->pegawai->nipg }} - {{ $user->pegawai->nama_lengkap }}
                            </a>
                        </li>
                        @endif

                        @if($user->klasis_id)
                        <li class="flex justify-between items-center border-b border-slate-100 pb-2">
                            <span class="text-slate-500 text-xs font-bold">Otoritas Klasis</span>
                            <span class="font-bold text-slate-900">{{ $user->klasisTugas->nama_klasis ?? '-' }}</span>
                        </li>
                        @endif

                        @if($user->jemaat_id)
                        <li class="flex justify-between items-center border-b border-slate-100 pb-2">
                            <span class="text-slate-500 text-xs font-bold">Otoritas Jemaat</span>
                            <span class="font-bold text-slate-900">{{ $user->jemaatTugas->nama_jemaat ?? '-' }}</span>
                        </li>
                        @endif

                        @if($user->jenis_wadah_id)
                        <li class="flex justify-between items-center">
                            <span class="text-slate-500 text-xs font-bold">Otoritas Wadah</span>
                            <span class="font-bold text-slate-900">{{ $user->jenisWadah->nama_wadah ?? '-' }}</span>
                        </li>
                        @endif
                    </ul>
                @else
                    <div class="bg-slate-50 border border-slate-200 p-6 rounded-lg text-center">
                        <i data-lucide="link" class="text-slate-400 text-2xl mb-2"></i>
                        <p class="text-xs text-slate-600 font-bold">Akun Independen</p>
                        <p class="text-xs text-slate-500 mt-1">Tidak terikat pada struktur kepegawaian atau wilayah tertentu (Tingkat Sinode).</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection