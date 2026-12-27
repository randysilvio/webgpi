@extends('layouts.publik')

@section('title', 'Berita & Kegiatan | '.($setting->site_name ?? 'Sinode GPI Papua'))

@section('content')
<section class="kepala-halaman">
    <canvas data-kain="halaman" aria-hidden="true"></canvas>
    @include('layouts.partials.kain-stola')
    <div class="wadah">
        <h1 class="judul-seksi buka">Berita dan kegiatan</h1>
        <p class="buka" style="--d: .28s">Warta pelayanan, kegiatan, dan pengumuman dari {{ $setting->site_name ?? 'Sinode GPI Papua' }}.</p>
    </div>
</section>

<section class="py-12 md:py-16">
    <div class="wadah">
        <div class="grid gap-x-8 gap-y-14 sm:grid-cols-2 lg:grid-cols-3" data-muncul>
            @forelse($posts as $post)
                @include('posts._kartu', ['post' => $post])
            @empty
                <p style="color: var(--abu)">Belum ada berita yang diterbitkan.</p>
            @endforelse
        </div>
        @if($posts->hasPages())
            <div class="mt-12">{{ $posts->links() }}</div>
        @endif
    </div>
</section>
@endsection
