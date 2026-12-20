@extends('layouts.publik')

@section('title', 'Struktur Organisasi · '.($setting->site_name ?? 'Sinode GPI Papua'))

@section('content')
<section class="pt-36 pb-14 text-white" style="background: var(--biru)">
    <div class="wadah">
        <h1 class="judul-seksi">Struktur organisasi</h1>
        <p class="mt-4 max-w-2xl text-[17px] text-white/75">Majelis Pekerja Sinode Gereja Protestan Indonesia di Papua{{ $periode ? ' periode '.$periode : '' }}, serta pimpinan Majelis Pekerja Klasis.</p>
    </div>
</section>

<section class="py-16 md:py-20">
    <div class="wadah space-y-16">
        <div>
            <h2 class="text-2xl font-bold" style="color: var(--biru)">Majelis Pekerja Sinode</h2>
            <p class="mt-2 text-sm" style="color: var(--abu)">Kantor Sinode: {{ \App\Support\Kop::data()['alamat'] }}</p>
            @if($mps->isEmpty())
                <p class="mt-6" style="color: var(--abu)">Susunan Majelis Pekerja Sinode belum diumumkan.</p>
            @else
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($mps as $s)
                        <div class="rounded-2xl border p-6 flex gap-4 items-start" style="border-color: var(--garis)">
                            @if($s->foto)
                                <img src="{{ $s->foto }}" alt="" class="w-16 h-16 rounded-full object-cover flex-shrink-0">
                            @else
                                <div class="w-16 h-16 rounded-full grid place-items-center flex-shrink-0 text-white font-bold" style="background: var(--biru)">{{ mb_substr(preg_replace('/^(Pdt|Pnt|Dkn|Dr|Drs|Ir)\.?\s*/i', '', $s->nama), 0, 1) }}</div>
                            @endif
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide" style="color: var(--abu)">{{ $s->jabatan }}</p>
                                <p class="mt-1 font-semibold leading-snug">{{ $s->nama }}</p>
                                @if($s->bidang)<p class="mt-1 text-sm" style="color: var(--abu)">{{ $s->bidang }}</p>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @foreach($badanLain as $badan => $anggota)
            <div>
                <h2 class="text-xl font-bold" style="color: var(--biru)">{{ $namaBadan[$badan] ?? $badan }}</h2>
                <ul class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach($anggota as $s)
                        <li><span style="color: var(--abu)">{{ $s->jabatan }}:</span> <span class="font-medium">{{ $s->nama }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <div>
            <h2 class="text-2xl font-bold" style="color: var(--biru)">Pimpinan klasis</h2>
            <div class="mt-6 overflow-x-auto">
                <table class="w-full text-left text-sm">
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
