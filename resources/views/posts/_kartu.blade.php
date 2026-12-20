{{-- Kartu berita untuk halaman publik. --}}
<article class="group flex flex-col min-w-0">
    <a href="{{ route('posts.public.show', $post->slug) }}" class="block aspect-video overflow-hidden rounded-xl" style="background: var(--pink)">
        @if($post->image_path && Storage::disk('public')->exists($post->image_path))
            <img src="{{ Storage::url($post->image_path) }}" alt="{{ $post->title }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]">
        @else
            <span class="flex h-full w-full items-center justify-center huruf-judul font-black text-[88px] transition duration-500 group-hover:scale-[1.04]" style="color: var(--merah-tua)" aria-hidden="true">{{ mb_strtoupper(mb_substr(preg_replace('/^[^\p{L}\p{N}]+/u', '', $post->title) ?: $post->title, 0, 1)) }}</span>
        @endif
    </a>
    <time class="mt-5 text-[14px] font-semibold" style="color: var(--merah)" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
    <h3 class="huruf-judul mt-2 font-bold text-[22px] leading-tight">
        <a href="{{ route('posts.public.show', $post->slug) }}" class="hover:underline decoration-2 underline-offset-4">{{ $post->title }}</a>
    </h3>
    <p class="mt-3 text-[15px] leading-relaxed line-clamp-3" style="color: var(--abu)">{{ \Illuminate\Support\Str::limit(strip_tags($post->content), 150) }}</p>
</article>
