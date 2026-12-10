@extends('layouts.publik')

@section('title', 'Berita & Kegiatan · '.($setting->site_name ?? 'Sinode GPI Papua'))

@section('content')
<section class="pt-36 pb-14 text-white" style="background: var(--biru)">
    <div class="wadah">
        <h1 class="judul-seksi">Berita dan kegiatan</h1>
        <p class="mt-4 max-w-2xl text-[17px] text-white/75">Warta pelayanan, kegiatan, dan pengumuman dari {{ $setting->site_name ?? 'Sinode GPI Papua' }}.</p>
    </div>
</section>

<section class="py-16 md:py-20">
    <div class="wadah">
        <div class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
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
