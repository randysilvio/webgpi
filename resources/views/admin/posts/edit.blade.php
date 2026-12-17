@extends('layouts.app')

@section('title', 'Ubah Berita')

@section('content')
@php
    $terjadwal = $post->status === 'published' && $post->published_at && $post->published_at->isFuture();
    $tayang = $post->status === 'published' && ! $terjadwal;
@endphp
<div class="max-w-4xl mx-auto" x-data="{ kembalikan: false }">
    <div class="flex flex-wrap items-center gap-3 mb-5">
        <a href="{{ route('admin.posts.index') }}" class="btn-icon" title="Kembali"><i data-lucide="arrow-left"></i></a>
        <h2 class="page-title">Ubah Berita</h2>
        @include('admin.posts._status', ['post' => $post])
        @if($tayang)
            <a href="{{ route('posts.public.show', $post->slug) }}" target="_blank" class="btn-light btn-sm ml-auto"><i data-lucide="external-link" class="w-4 h-4"></i> Lihat di situs</a>
        @endif
    </div>

    @if($post->status === 'draft' && $post->rejection_note)
        <div class="alert alert-warning">
            <i data-lucide="message-square-warning" class="w-5 h-5 shrink-0"></i>
            <div><b>Catatan redaksi:</b> {{ $post->rejection_note }}<br><span class="text-xs">Perbaiki lalu tekan "Kirim ke redaksi".</span></div>
        </div>
    @elseif($post->status === 'pending' && $redaksi)
        <div class="alert alert-info">
            <i data-lucide="inbox" class="w-5 h-5 shrink-0"></i>
            <div>Dikirim oleh <b>{{ $post->author->name ?? 'pengguna' }}</b>. Periksa isinya, lalu terbitkan atau kembalikan dengan catatan.</div>
        </div>
    @elseif($post->status === 'published' && ! $redaksi)
        <div class="alert alert-info">
            <i data-lucide="info" class="w-5 h-5 shrink-0"></i>
            <div>Berita ini sudah tayang. Perubahan akan diperiksa redaksi dulu, dan berita tidak tampil sampai diterbitkan lagi.</div>
        </div>
    @endif

    <form action="{{ route('admin.posts.update', $post) }}" method="POST" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="card overflow-hidden">
            <div class="p-5 sm:p-6 space-y-5">
                <div>
                    <label class="label" for="judul">Judul <span class="text-red-600">*</span></label>
                    <input type="text" id="judul" name="title" value="{{ old('title', $post->title) }}" required maxlength="255" class="input w-full text-base">
                    @error('title') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                @if($post->image_path)
                    <div class="flex items-start gap-4">
                        <img src="{{ Storage::url($post->image_path) }}" alt="" class="w-48 aspect-video object-cover rounded-lg border border-slate-200">
                        <div class="text-sm">
                            <p class="font-medium text-slate-700">Gambar saat ini</p>
                            <p class="hint">Pilih foto baru di bawah untuk menggantinya.</p>
                            <label class="mt-2 inline-flex items-center gap-2 text-xs font-semibold text-red-600 cursor-pointer">
                                <input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-red-600"> Hapus gambar
                            </label>
                        </div>
                    </div>
                @endif

                @include('admin.posts._foto-berita')

                <div>
                    <label class="label" for="isi">Isi berita <span class="text-red-600">*</span></label>
                    <textarea id="isi" name="content" rows="12" required class="input w-full leading-relaxed">{{ old('content', $post->content) }}</textarea>
                    @error('content') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                @if($redaksi && $post->status === 'pending')
                    <div x-show="kembalikan" x-cloak>
                        <label class="label">Catatan untuk penulis</label>
                        <textarea name="catatan_redaksi" rows="2" class="input w-full" placeholder="mis. Mohon lengkapi tanggal dan tempat kegiatan." :disabled="! kembalikan"></textarea>
                    </div>
                @endif
            </div>

            <div class="px-5 sm:px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-end gap-2">
                <a href="{{ route('admin.posts.index') }}" class="btn-ghost mr-auto">Batal</a>

                @if($redaksi)
                    @if($post->status === 'pending')
                        <button type="button" x-show="! kembalikan" @click="kembalikan = true" class="btn-light">Kembalikan ke penulis</button>
                        <button type="submit" x-show="kembalikan" x-cloak name="action_type" value="draft" class="btn-danger">Kirim catatan &amp; kembalikan</button>
                    @elseif($post->status === 'published')
                        <button type="submit" name="action_type" value="draft" class="btn-light" onclick="return confirm('Turunkan berita ini dari situs?')">Turunkan dari situs</button>
                    @endif
                    <button type="submit" class="btn-light">Simpan</button>
                    @if($post->status !== 'published')
                        <button type="submit" name="action_type" value="publish" class="btn-primary"><i data-lucide="send"></i> Terbitkan</button>
                    @endif
                @else
                    @if($post->status === 'draft')
                        <button type="submit" class="btn-light">Simpan draf</button>
                        <button type="submit" name="action_type" value="pending" class="btn-primary"><i data-lucide="send"></i> Kirim ke redaksi</button>
                    @elseif($post->status === 'published')
                        <button type="submit" class="btn-primary"><i data-lucide="send"></i> Kirim perubahan ke redaksi</button>
                    @else
                        <button type="submit" class="btn-primary"><i data-lucide="check"></i> Simpan</button>
                    @endif
                @endif
            </div>
        </div>
    </form>
</div>
@endsection
