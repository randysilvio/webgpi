@extends('layouts.publik')

@section('title', $post->title.' · '.($setting->site_name ?? 'Sinode GPI Papua'))
@section('deskripsi', \Illuminate\Support\Str::limit(strip_tags($post->content), 155))

@section('content')
<article class="pt-32 pb-20">
    <header class="wadah max-w-3xl">
        <a href="{{ route('posts.public.index') }}" class="inline-flex items-center gap-1.5 text-[15px] font-medium hover:underline" style="color: var(--abu)"><i data-lucide="arrow-left" class="w-4 h-4"></i> Semua berita</a>
        <time class="mt-8 block text-[15px] font-semibold" style="color: var(--merah)" datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->translatedFormat('l, d F Y') }}</time>
        <h1 class="huruf-judul mt-3 font-black text-[36px] md:text-[54px]">{{ $post->title }}</h1>
    </header>

    @if ($post->image_path && Storage::disk('public')->exists($post->image_path))
        <div class="wadah max-w-4xl mt-10">
            <img src="{{ Storage::url($post->image_path) }}" alt="{{ $post->title }}" class="mx-auto block w-auto h-auto max-w-full max-h-[85vh] rounded-2xl">
        </div>
    @endif

    <div class="wadah max-w-3xl mt-10 text-[18px] leading-[1.8]">
        {!! nl2br(e($post->content)) !!}
    </div>

    <div style="border-color: var(--garis)" class="wadah max-w-3xl mt-14 pt-8 border-t flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('posts.public.index') }}" class="tombol tombol-isi"><i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke berita</a>
        <button type="button" class="tombol border" style="border-color: var(--garis)" x-data @click="navigator.share ? navigator.share({ title: @js($post->title), url: location.href }) : navigator.clipboard.writeText(location.href).then(() => $el.lastElementChild.textContent = 'Tautan disalin')">
            <i data-lucide="share-2" class="w-4 h-4"></i> <span>Bagikan</span>
        </button>
        <a href="https://wa.me/?text={{ rawurlencode($post->title.' — '.url()->current()) }}" target="_blank" rel="noopener" class="tombol border" style="border-color: var(--garis)">
            <i data-lucide="message-circle" class="w-4 h-4"></i> <span>WhatsApp</span>
        </a>
    </div>
</article>
@endsection
