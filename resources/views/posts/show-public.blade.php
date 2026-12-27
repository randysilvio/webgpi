@extends('layouts.publik')

@section('title', $post->title.' | '.($setting->site_name ?? 'Sinode GPI Papua'))
@section('deskripsi', $post->ringkasan(155))

@section('content')
<article class="artikel">
    <a href="{{ route('posts.public.index') }}" class="tautan text-[16px]">Semua berita</a>
    <time class="mt-9 block text-[16px]" style="color: var(--abu)" datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->translatedFormat('l, d F Y') }}</time>
    <h1 class="huruf-judul mt-3 text-[34px] md:text-[52px]" style="line-height: 1.08">{{ $post->title }}</h1>

    @if ($post->image_path && Storage::disk('public')->exists($post->image_path))
        <img src="{{ Storage::url($post->image_path) }}" alt="{{ $post->title }}" style="view-transition-name: foto-berita" class="mt-9 block w-auto h-auto max-w-full max-h-[85vh] rounded-lg">
    @endif

    <div class="artikel-teks mt-10">{{ $post->isiHtml() }}</div>

    <div style="border-color: var(--garis)" class="mt-14 pt-8 border-t flex flex-wrap items-center gap-3">
        <a href="{{ route('posts.public.index') }}" class="tombol tombol-isi">Berita lainnya</a>
        <button type="button" class="tombol tombol-garis" x-data @click="navigator.share ? navigator.share({ title: @js($post->title), url: location.href }).catch(() => {}) : navigator.clipboard.writeText(location.href).then(() => $el.lastElementChild.textContent = 'Tautan disalin')">
            <span>Bagikan</span>
        </button>
        <a href="https://wa.me/?text={{ rawurlencode($post->title.': '.url()->current()) }}" target="_blank" rel="noopener" class="tombol tombol-garis">
            <span>WhatsApp</span>
        </a>
    </div>
</article>
@endsection
