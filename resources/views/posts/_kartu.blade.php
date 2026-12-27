{{-- Kartu berita untuk halaman publik. --}}
<article class="flex flex-col min-w-0">
    <a href="{{ route('posts.public.show', $post->slug) }}" class="bingkai" tabindex="-1" aria-hidden="true" @if($post->image_path) data-foto="{{ route('posts.public.show', $post->slug, false) }}" @endif>
        @if($post->image_path && Storage::disk('public')->exists($post->image_path))
            <img src="{{ Storage::url($post->image_path) }}" alt="" loading="{{ ($loop->index ?? 9) < 6 ? 'eager' : 'lazy' }}">
        @else
            @include('posts._tanpa-foto', ['post' => $post, 'besar' => false])
        @endif
    </a>
    <time class="mt-5 text-[15px]" style="color: var(--abu)" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
    <h3 class="huruf-judul mt-1.5 text-[23px]">
        <a href="{{ route('posts.public.show', $post->slug) }}" class="tautan-judul">{{ $post->title }}</a>
    </h3>
    <p class="mt-2.5 text-[16px] leading-relaxed line-clamp-3" style="color: var(--abu)">{{ $post->ringkasan(150) }}</p>
</article>
