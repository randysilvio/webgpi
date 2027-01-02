@extends('layouts.publik')

@section('title', 'Pelindungan Data Pribadi | '.($setting->site_name ?? 'Sinode GPI Papua'))
@section('deskripsi', 'Bagaimana GPI Papua memakai dan menjaga data pribadi warga jemaat.')

@section('content')
<section class="kepala-halaman">
    <canvas data-kain="halaman" aria-hidden="true"></canvas>
    @include('layouts.partials.kain-stola')
    <div class="wadah">
        <h1 class="judul-seksi buka">Pelindungan data pribadi</h1>
        <p class="buka" style="--d: .28s">Data warga jemaat hanya dipakai untuk pelayanan gereja.</p>
    </div>
</section>

<section class="py-12 md:py-16">
    <div class="wadah">
        <dl>
            @foreach(\App\Support\PelindunganData::RINCIAN as $judul => $isi)
                <div class="border-t py-6 grid gap-2 md:grid-cols-12 md:gap-8" style="border-color: var(--garis)">
                    <dt class="huruf-judul text-[20px] font-bold md:col-span-4" style="color: var(--biru)">{{ $judul }}</dt>
                    <dd class="text-[16px] leading-relaxed md:col-span-8">{{ $isi }}</dd>
                </div>
            @endforeach
            <div class="border-t py-6 grid gap-2 md:grid-cols-12 md:gap-8" style="border-color: var(--garis)">
                <dt class="huruf-judul text-[20px] font-bold md:col-span-4" style="color: var(--biru)">Kontak</dt>
                <dd class="text-[16px] leading-relaxed md:col-span-8">Kantor jemaat Anda, atau kantor sinode: {{ \App\Support\Kop::data()['alamat'] }}@if($setting->contact_phone ?? null), telepon {{ $setting->contact_phone }}@endif
                    @if($setting->contact_email ?? null), email <a href="mailto:{{ $setting->contact_email }}" class="underline [overflow-wrap:anywhere]">{{ $setting->contact_email }}</a>@endif
                </dd>
            </div>
        </dl>
    </div>
</section>
@endsection
