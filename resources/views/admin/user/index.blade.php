@extends('layouts.app')

@section('title', 'Pangkalan Data Pengguna')

@section('content')
<div class="space-y-6">
    {{-- Header & Pencarian --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Otorisasi & Pengguna Sistem</h2>
            <p class="text-xs text-slate-600 mt-1">Sistem kontrol pangkalan data hak akses administrator dan pelayan.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
            <form action="{{ route('admin.users.index') }}" method="GET" class="relative w-full sm:w-64">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Pencarian Nama / Email..." 
                    class="input w-full pl-10 pr-4 bg-slate-50">
                <i data-lucide="search" class="absolute left-3 top-2.5 text-slate-400"></i>
            </form>
            <a href="{{ route('admin.users.create') }}" class="bg-brand-800 hover:bg-brand-900 text-white px-4 py-2 rounded-lg text-xs font-bold tracking-wide shadow-sm transition flex items-center justify-center">
                <i data-lucide="user-plus"></i> Registrasi Baru
            </a>
        </div>
    </div>

    {{-- Tabel Arsip --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200 text-xs text-slate-700 font-bold">
                        <th class="px-6 py-3">Identitas Pengguna</th>
                        <th class="px-6 py-3">Hak Otoritas (Role)</th>
                        <th class="px-6 py-3">Wilayah Kerja / Tautan</th>
                        <th class="px-6 py-3 text-center">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($users as $user)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="h-10 w-10 rounded-lg bg-slate-200 border border-slate-300 flex items-center justify-center font-bold text-slate-500">
                                    {{ substr($user->name, 0, 1) }}
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900">{{ $user->name }}</div>
                                    <div class="text-xs text-slate-500 font-medium">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-wrap gap-1">
                                @forelse($user->roles as $role)
                                    <span class="px-2 py-1 bg-brand-800 text-white text-xs font-bold rounded-lg">{{ $role->name }}</span>
                                @empty
                                    <span class="text-xs text-slate-400 italic">Tanpa Otoritas</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-xs space-y-1">
                                @if($user->pegawai)
                                    <div class="text-brand-800 font-bold">Pegawai: {{ $user->pegawai->nipg }}</div>
                                @endif
                                @if($user->klasis_id)
                                    <div class="text-slate-700">Klasis {{ $user->klasisTugas->nama_klasis ?? '-' }}</div>
                                @endif
                                @if($user->jemaat_id)
                                    <div class="text-slate-700">Jemaat {{ $user->jemaatTugas->nama_jemaat ?? '-' }}</div>
                                @endif
                                @if(!$user->pegawai && !$user->klasis_id && !$user->jemaat_id)
                                    <span class="text-slate-400 italic">Pusat Sinode / Tidak Spesifik</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-3">
                                <a href="{{ route('admin.users.show', $user->id) }}" class="text-slate-400 hover:text-brand-800 transition" title="Tinjau Detail">
                                    <i data-lucide="eye" class="text-sm"></i>
                                </a>

                                @if(Auth::user()->hasRole('Super Admin') && $user->id !== Auth::id() && !$user->hasRole('Super Admin'))
                                    <a href="{{ route('admin.users.impersonate', $user->id) }}" class="text-slate-400 hover:text-green-700 transition" title="Login Sebagai Pengguna Ini" onclick="return confirm('Anda akan dialihkan dan bertindak sebagai {{ $user->name }}. Lanjutkan?');">
                                        <i data-lucide="log-in" class="text-sm"></i>
                                    </a>
                                @endif

                                <a href="{{ route('admin.users.edit', $user->id) }}" class="text-slate-400 hover:text-yellow-600 transition" title="Modifikasi">
                                    <i data-lucide="pencil" class="text-sm"></i>
                                </a>
                                
                                @if($user->id !== 1 && $user->id !== Auth::id())
                                    <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" class="inline" onsubmit="return confirm('Peringatan: Pencabutan akses ini bersifat permanen. Lanjutkan?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-red-700 transition" title="Cabut Akses">
                                            <i data-lucide="trash-2" class="text-sm"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-slate-500 text-sm">
                            
                            Pangkalan data pengguna tidak ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($users->hasPages())
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection