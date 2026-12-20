{{--
    Sorotan berita: satu berita utama besar + daftar berita terkini di sampingnya.
    Foto tampil utuh 16:9 tanpa teks di atasnya, karena foto dari editor berita sudah memuat
    keterangan di bagian bawah gambar (teks yang ditumpuk akan bertabrakan).
--}}
@php
    $utama = $items->first();
    $sisa = $items->slice(1);
    $gambar = fn ($p) => $p->image_path && Storage::disk('public')->exists($p->image_path) ? Storage::url($p->image_path) : null;
@endphp

<div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
    {{-- Berita utama --}}
    <article class="group relative {{ $sisa->isEmpty() ? 'lg:col-span-12 lg:grid lg:grid-cols-12 lg:gap-12 lg:items-center' : 'lg:col-span-7' }}">
        <div class="relative aspect-video overflow-hidden rounded-2xl {{ $sisa->isEmpty() ? 'lg:col-span-7' : '' }}" style="background: var(--biru)">
            @if($src = $gambar($utama))
                <img src="{{ $src }}" alt="{{ $utama->title }}" class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-[1.03]">
            @else
                @include('posts._tanpa-foto', ['post' => $utama, 'besar' => true])
            @endif
            <span class="absolute left-4 top-4 rounded-full px-3 py-1 text-[12px] font-bold uppercase tracking-wider text-white shadow" style="background: var(--merah)">Terbaru</span>
        </div>
        <div class="{{ $sisa->isEmpty() ? 'lg:col-span-5 mt-6 lg:mt-0' : 'mt-6' }}">
            <time class="text-[14px] font-semibold" style="color: var(--merah)" datetime="{{ $utama->published_at?->toDateString() }}">{{ $utama->published_at?->translatedFormat('l, d F Y') }}</time>
            <h3 class="huruf-judul mt-2 font-extrabold text-[28px] sm:text-[34px]">
                <a href="{{ route('posts.public.show', $utama->slug) }}" class="after:absolute after:inset-0 decoration-2 underline-offset-[5px] group-hover:underline">{{ $utama->title }}</a>
            </h3>
            <p class="mt-3 text-[16px] leading-relaxed line-clamp-3" style="color: var(--abu)">{{ \Illuminate\Support\Str::limit(strip_tags($utama->content), 220) }}</p>
            <span class="tautan-panah mt-5">Baca selengkapnya <i data-lucide="arrow-right" class="w-4 h-4"></i></span>
        </div>
    </article>

    {{-- Berita terkini lainnya --}}
    @if($sisa->isNotEmpty())
        <div class="lg:col-span-5">
            <ul class="divide-y border-y" style="border-color: var(--garis)">
                @foreach($sisa as $post)
                    <li class="group relative grid grid-cols-[132px_minmax(0,1fr)] sm:grid-cols-[168px_minmax(0,1fr)] items-center gap-5 py-5" style="border-color: var(--garis)">
                        <div class="relative aspect-video overflow-hidden rounded-xl" style="background: var(--biru)">
                            @if($src = $gambar($post))
                                <img src="{{ $src }}" alt="" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.05]">
                            @else
                                @include('posts._tanpa-foto', ['post' => $post, 'besar' => false])
                            @endif
                        </div>
                        <div class="min-w-0">
                            <time class="text-[13px] font-semibold" style="color: var(--merah)" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
                            <h4 class="huruf-judul mt-1 font-bold text-[17px] sm:text-[18px] leading-snug line-clamp-3">
                                <a href="{{ route('posts.public.show', $post->slug) }}" class="after:absolute after:inset-0 decoration-2 underline-offset-4 group-hover:underline">{{ $post->title }}</a>
                            </h4>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
