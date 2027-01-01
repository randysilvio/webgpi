@extends('layouts.publik')

@section('title', 'Struktur Organisasi | '.($setting->site_name ?? 'Sinode GPI Papua'))

@section('content')
<section class="kepala-halaman">
    <canvas data-kain="halaman" aria-hidden="true"></canvas>
    @include('layouts.partials.kain-stola')
    <div class="wadah">
        <h1 class="judul-seksi buka">Struktur organisasi</h1>
        <p class="buka" style="--d: .28s">Majelis Pekerja Sinode Gereja Protestan Indonesia di Papua{{ $periode ? ' periode '.$periode : '' }}, serta pimpinan Majelis Pekerja Klasis.</p>
    </div>
</section>

<section class="py-12 md:py-16">
    <div class="wadah space-y-16">
        <div>
            <h2 class="huruf-judul text-[28px] font-bold" style="color: var(--biru)">Majelis Pekerja Sinode</h2>
            <p class="mt-2 text-[15px]" style="color: var(--abu)">Kantor Sinode: {{ \App\Support\Kop::data()['alamat'] }}</p>
            @if($mps->isEmpty())
                <p class="mt-6" style="color: var(--abu)">Susunan Majelis Pekerja Sinode belum diumumkan.</p>
            @else
                <ul class="mt-8 grid gap-x-10 sm:grid-cols-2 lg:grid-cols-3" data-muncul>
                    @foreach($mps as $s)
                        <li class="border-t py-5 flex gap-4" style="border-color: var(--garis)">
                            @if($s->foto)<img src="{{ $s->foto }}" alt="" class="w-20 h-24 object-cover shrink-0">@endif
                            <div class="min-w-0">
                                <p class="font-semibold leading-snug">{{ $s->nama }}</p>
                                <p class="mt-1 text-[15px]" style="color: var(--merah)">{{ $s->jabatan }}</p>
                                @if($s->bidang)<p class="mt-0.5 text-[15px]" style="color: var(--abu)">{{ $s->bidang }}</p>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @foreach($badanLain as $badan => $anggota)
            <div>
                <h2 class="huruf-judul text-[24px] font-bold" style="color: var(--biru)">{{ $namaBadan[$badan] ?? $badan }}</h2>
                <ul class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach($anggota as $s)
                        <li><span style="color: var(--abu)">{{ $s->jabatan }}{{ $badan === \App\Models\StrukturOrganisasi::BADAN_KANTOR && $s->bidang ? ' '.$s->bidang : '' }}:</span> <span class="font-medium">{{ $s->nama }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <div>
            <h2 class="huruf-judul text-[28px] font-bold" style="color: var(--biru)">Pimpinan klasis</h2>
            <div class="mt-6 overflow-x-auto" data-muncul>
                <table class="w-full text-left text-[16px]">
                    <thead><tr class="border-b" style="border-color: var(--garis)"><th class="py-3 pr-4">Klasis</th><th class="py-3 pr-4">Pusat</th><th class="py-3 pr-4">Ketua MPK</th><th class="py-3">Sekretaris</th></tr></thead>
                    <tbody>
                        @foreach($klasis as $k)
                            <tr class="border-b" style="border-color: var(--garis)">
                                <td class="py-3 pr-4 font-medium">{{ $k->nama_klasis }}</td>
                                <td class="py-3 pr-4">{{ $k->pusat_klasis ?? '-' }}</td>
                                <td class="py-3 pr-4">{{ $k->ketua->nama ?? '-' }}</td>
                                <td class="py-3">{{ $k->sekretaris->nama ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
