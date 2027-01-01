{{--
    Berita di beranda: satu berita utama berfoto dan daftar berita lain dengan tanggal besar.
    Foto tampil tanpa teks di atasnya, karena foto dari editor berita sudah memuat
    keterangan di bagian bawah gambar (teks yang ditumpuk akan bertabrakan).
--}}
@php
    $gambar = fn ($p) => $p->image_path && Storage::disk('public')->exists($p->image_path) ? Storage::url($p->image_path) : null;
    $utama = $items->first($gambar) ?? $items->first();
    $sisa = $items->reject(fn ($p) => $p->is($utama))->take(4);
@endphp
<div class="n-berita {{ $sisa->isEmpty() ? 'n-satu' : '' }}">
    <article class="n-utama" data-muncul>
        <div class="bingkai" @if($utama->image_path) data-foto="{{ route('posts.public.show', $utama->slug, false) }}" @endif>
            @if($src = $gambar($utama))
                <img src="{{ $src }}" alt="">
            @else
                @include('posts._tanpa-foto', ['post' => $utama, 'besar' => true])
            @endif
        </div>
        <div class="n-isi">
            <time datetime="{{ $utama->published_at?->toDateString() }}">{{ $utama->published_at?->translatedFormat('l, d F Y') }}</time>
            <h3 class="huruf-judul"><a href="{{ route('posts.public.show', $utama->slug) }}" class="tautan-judul after:absolute after:inset-0">{{ $utama->title }}</a></h3>
        </div>
    </article>

    @if($sisa->isNotEmpty())
        <ul class="n-daftar" data-muncul>
            @foreach($sisa as $post)
                <li>
                    <time class="n-tgl" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('d') }}<small>{{ $post->published_at?->translatedFormat($post->published_at->isCurrentYear() ? 'F' : 'M Y') }}</small></time>
                    <div class="min-w-0">
                        <h3 class="huruf-judul"><a href="{{ route('posts.public.show', $post->slug) }}" class="tautan-judul after:absolute after:inset-0">{{ $post->title }}</a></h3>
                        <p>{{ $post->ringkasan(120) }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
