@extends('layouts.app')

@section('title', 'Berita')

@section('content')
@php
    $tab = request('status');
    $tabs = ['' => 'Semua', 'pending' => 'Menunggu redaksi', 'draft' => 'Draf', 'published' => 'Tayang'];
@endphp
<x-admin-index
    title="Berita"
    :subtitle="$redaksi ? 'Tulis, periksa, dan terbitkan berita ke situs.' : 'Berita yang Anda tulis. Redaksi (Admin Bidang 4) memeriksa sebelum tayang.'"
    create-route="{{ route('admin.posts.create') }}"
    create-label="Tulis berita"
    :pagination="$posts"
>
    <x-slot name="sisipan">
        <div class="flex flex-wrap gap-2">
            @foreach($tabs as $kunci => $nama)
                <a href="{{ route('admin.posts.index', array_filter(['status' => $kunci])) }}"
                   class="px-3.5 py-1.5 rounded-full text-sm font-medium border transition {{ (string) $tab === (string) $kunci ? 'bg-brand-800 text-white border-brand-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                    {{ $nama }}
                    @if($kunci === 'pending' && $redaksi && $pendingCount)
                        <span class="ml-1 rounded-full bg-emas-100 text-emas-700 text-[11px] font-semibold px-1.5">{{ $pendingCount }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </x-slot>

    <x-slot name="tableHead">
        <th class="px-5 py-3">Berita</th>
        <th class="px-5 py-3 w-44 hidden sm:table-cell">Status</th>
        <th class="px-5 py-3 sm:w-56 text-right"><span class="hidden sm:inline">Tindakan</span></th>
    </x-slot>

    @forelse ($posts as $post)
        @php $tayang = $post->status === 'published' && $post->published_at && ! $post->published_at->isFuture(); @endphp
        <tr class="hover:bg-slate-50/60">
            <td class="px-5 py-3">
                <a href="{{ route('admin.posts.edit', $post) }}" class="flex items-center gap-4 group">
                    <div class="h-14 w-20 sm:w-24 shrink-0 rounded-lg overflow-hidden bg-slate-100 grid place-items-center text-slate-300">
                        @if($post->image_path)
                            <img src="{{ Storage::url($post->image_path) }}" alt="" loading="lazy" class="h-full w-full object-cover">
                        @else
                            <i data-lucide="image" class="w-5 h-5"></i>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="font-semibold text-slate-900 leading-snug line-clamp-2 group-hover:text-brand-800">{{ $post->title }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $post->author->name ?? 'Sistem' }} · {{ ($post->published_at ?? $post->updated_at)?->translatedFormat('d M Y') }}
                        </div>
                        <div class="sm:hidden mt-1">@include('admin.posts._status', ['post' => $post])</div>
                    </div>
                </a>
            </td>
            <td class="px-5 py-3 hidden sm:table-cell">@include('admin.posts._status', ['post' => $post])</td>
            <td class="px-3 sm:px-5 py-3">
                <div class="flex flex-col sm:flex-row items-end sm:items-center justify-end gap-1">
                    @if($redaksi && $post->status === 'pending')
                        <form action="{{ route('admin.posts.terbitkan', $post) }}" method="POST">
                            @csrf
                            <button class="btn-primary btn-sm" title="Terbitkan sekarang"><i data-lucide="send" class="w-4 h-4"></i> Terbitkan</button>
                        </form>
                    @endif
                    @if($tayang)
                        <a href="{{ route('posts.public.show', $post->slug) }}" target="_blank" class="btn-icon" title="Lihat di situs"><i data-lucide="external-link"></i></a>
                    @endif
                    <a href="{{ route('admin.posts.edit', $post) }}" class="btn-icon" title="Ubah"><i data-lucide="pencil"></i></a>
                    <form action="{{ route('admin.posts.destroy', $post) }}" method="POST" onsubmit="return confirm('Hapus berita ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-icon hover:!text-rose-600" title="Hapus"><i data-lucide="trash-2"></i></button>
                    </form>
                </div>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="3" class="px-5 py-14 text-center">
                <p class="text-slate-500 text-sm">Belum ada berita{{ $tab ? ' di daftar ini' : '' }}.</p>
                <a href="{{ route('admin.posts.create') }}" class="btn-primary btn-sm mt-3"><i data-lucide="plus" class="w-4 h-4"></i> Tulis berita pertama</a>
            </td>
        </tr>
    @endforelse
</x-admin-index>

@if(session('success'))
    {{-- Berita berhasil disimpan: hapus salinan tulisan sementara di peramban. --}}
    <script>try { localStorage.removeItem('drafBerita.baru'); } catch (e) {}</script>
@endif
@endsection
