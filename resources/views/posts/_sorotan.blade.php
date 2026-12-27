{{--
    Berita di beranda: satu berita utama besar dan daftar berita berfoto di sampingnya.
    Foto tampil utuh 16:9 tanpa teks di atasnya, karena foto dari editor berita sudah memuat
    keterangan di bagian bawah gambar (teks yang ditumpuk akan bertabrakan).
--}}
@php
    $gambar = fn ($p) => $p->image_path && Storage::disk('public')->exists($p->image_path) ? Storage::url($p->image_path) : null;
    $utama = $items->first($gambar) ?? $items->first();
    $sisa = $items->reject(fn ($p) => $p->is($utama))->take(4);
@endphp
<div class="grid gap-x-14 gap-y-12 lg:grid-cols-12">
    <article class="relative {{ $sisa->isEmpty() ? 'lg:col-span-10' : 'lg:col-span-7' }}" data-muncul>
        <div class="bingkai" @if($utama->image_path) data-foto="{{ route('posts.public.show', $utama->slug, false) }}" @endif>
            @if($src = $gambar($utama))
                <img src="{{ $src }}" alt="">
            @else
                @include('posts._tanpa-foto', ['post' => $utama, 'besar' => true])
            @endif
        </div>
        <time class="mt-6 block text-[15px]" style="color: var(--abu)" datetime="{{ $utama->published_at?->toDateString() }}">{{ $utama->published_at?->translatedFormat('l, d F Y') }}</time>
        <h3 class="huruf-judul mt-2 text-[28px] sm:text-[36px]">
            <a href="{{ route('posts.public.show', $utama->slug) }}" class="tautan-judul after:absolute after:inset-0">{{ $utama->title }}</a>
        </h3>
        <p class="mt-3 max-w-[60ch] line-clamp-3" style="color: var(--abu)">{{ $utama->ringkasan(220) }}</p>
    </article>

    @if($sisa->isNotEmpty())
        <ul class="lg:col-span-5 lg:-mt-6" data-muncul>
            @foreach($sisa as $post)
                @php $src = $gambar($post); @endphp
                <li class="relative grid items-center gap-5 border-b py-6 {{ $src ? 'grid-cols-[minmax(0,1fr)_128px] sm:grid-cols-[minmax(0,1fr)_168px]' : '' }}" style="border-color: var(--garis)">
                    @if($src)<div class="bingkai order-last" data-foto="{{ route('posts.public.show', $post->slug, false) }}"><img src="{{ $src }}" alt=""></div>@endif
                    <div class="min-w-0">
                        <time class="block text-[14.5px]" style="color: var(--abu)" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
                        <h3 class="huruf-judul mt-1 text-[21px]" style="line-height: 1.25">
                            <a href="{{ route('posts.public.show', $post->slug) }}" class="tautan-judul after:absolute after:inset-0">{{ $post->title }}</a>
                        </h3>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
