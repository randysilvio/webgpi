@extends('layouts.app')

@section('title', 'Tinjauan Profil Jemaat')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{ activeTab: 'profil' }">

    {{-- KOP HEADER --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus p-6 flex flex-col md:flex-row items-center md:items-start gap-6 border-l-8">
        <div class="h-28 w-28 rounded-lg border border-slate-300 flex items-center justify-center bg-slate-100 overflow-hidden shrink-0 shadow-inner">
            @if($jemaat->foto_gereja_path)
                <img src="{{ Storage::url($jemaat->foto_gereja_path) }}" class="h-full w-full object-cover">
            @else
                
            @endif
        </div>
        <div class="flex-1 text-center md:text-left">
            <h1 class="text-2xl font-semibold text-slate-900 leading-tight mb-1">{{ $jemaat->nama_jemaat }}</h1>
            <div class="flex flex-wrap items-center justify-center md:justify-start gap-2 text-xs font-bold text-slate-600 mb-3">
                <span class="bg-brand-100 text-brand-800 px-2 py-0.5 rounded-lg border border-brand-200 font-mono">KODE: {{ $jemaat->kode_jemaat ?? 'N/A' }}</span>
                <span>{{ $jemaat->klasis->nama_klasis ?? 'Pusat Sinode' }}</span>
            </div>
            
            <div class="flex flex-wrap justify-center md:justify-start gap-3">
                <span class="px-3 py-1 rounded-lg text-xs font-semibold bg-slate-100 border border-slate-300 text-slate-700">
                    Status: {{ $jemaat->status_jemaat }}
                </span>
                <span class="px-3 py-1 bg-green-50 border border-green-200 text-green-800 rounded-lg text-xs font-semibold">
                    {{ number_format($jemaat->real_total_kk ?? 0) }} Keluarga
                </span>
                <span class="px-3 py-1 bg-brand-50 border border-brand-200 text-brand-800 rounded-lg text-xs font-semibold">
                    {{ number_format($jemaat->real_total_jiwa ?? 0) }} Jiwa
                </span>
            </div>
            @if(isset($hitungan) && ($hitungan->tamu || $hitungan->keluarga_pendeta))
                <p class="mt-3 text-xs text-slate-500">
                    Hitungan resmi di atas tidak termasuk
                    {{ collect([
                        $hitungan->tamu ? $hitungan->tamu.' jemaat tamu' : null,
                        $hitungan->keluarga_pendeta ? $hitungan->keluarga_pendeta.' jiwa keluarga pendeta ('.$hitungan->pendeta.' keluarga)' : null,
                    ])->filter()->implode(' dan ') }}
                    yang tercatat dan dilayani di jemaat ini.
                </p>
            @endif
        </div>
        <div class="flex flex-col gap-2 shrink-0 w-full md:w-auto mt-4 md:mt-0">
            <a href="{{ route('admin.jemaat.index') }}" class="text-center px-4 py-2 bg-white border border-slate-200/80 text-slate-700 text-xs font-bold rounded-2xl hover:bg-slate-100 transition shadow-halus">
                <i data-lucide="arrow-left"></i> Indeks Wilayah
            </a>
            @if(\App\Support\Akses::boleh('jemaat_ubah'))
            <a href="{{ route('admin.jemaat.edit', $jemaat->id) }}" class="text-center px-4 py-2 bg-brand-800 text-white text-xs font-bold rounded-lg hover:bg-brand-900 transition shadow-sm">
                <i data-lucide="pencil"></i> Modifikasi
            </a>
            @endif
            <a href="{{ route('admin.jemaat.cetak', $jemaat->id) }}" target="_blank" class="text-center px-4 py-2 bg-white border border-slate-200/80 text-green-700 text-xs font-bold rounded-2xl hover:bg-green-50 transition shadow-halus">
                <i data-lucide="printer"></i> Cetak Profil
            </a>
        </div>
    </div>

    {{-- MENU TAB FORMAL --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden mb-10">
        <div class="flex border-b border-slate-200 bg-slate-50 overflow-x-auto">
            <button @click="activeTab = 'profil'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'profil', 'text-slate-600 hover:text-slate-900': activeTab !== 'profil'}" class="px-6 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                1. Data Administratif
            </button>
            <button @click="activeTab = 'demografi'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'demografi', 'text-slate-600 hover:text-slate-900': activeTab !== 'demografi'}" class="px-6 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                2. Demografi Umat
            </button>
            <button @click="activeTab = 'sdm'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'sdm', 'text-slate-600 hover:text-slate-900': activeTab !== 'sdm'}" class="px-6 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                3. Pelayan Firman
            </button>
        </div>

        <div class="p-8 min-h-[350px]">
            
            {{-- TAB 1: PROFIL ADMINISTRATIF --}}
            <div x-show="activeTab === 'profil'" x-cloak>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-8">
                    <div>
                        <h4 class="text-xs font-semibold text-slate-400 border-b border-slate-100 pb-2 mb-4">Informasi Umum</h4>
                        <table class="w-full text-sm text-slate-700">
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Jenis Pelayanan</td><td class="py-2.5 font-bold text-slate-900">{{ $jemaat->jenis_jemaat }}</td></tr>
                            <tr><td class="py-2.5 font-bold w-1/3 text-xs">Tanggal Peresmian</td><td class="py-2.5 font-bold text-slate-900">{{ $jemaat->tanggal_berdiri ? \Carbon\Carbon::parse($jemaat->tanggal_berdiri)->isoFormat('D MMMM Y') : 'Belum Terdata' }}</td></tr>
                        </table>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold text-slate-400 border-b border-slate-100 pb-2 mb-4">Kontak & Lokasi</h4>
                        <table class="w-full text-sm text-slate-700">
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Telepon Sekretariat</td><td class="py-2.5 font-mono text-xs font-bold text-slate-900">{{ $jemaat->telepon_kantor ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Surat Elektronik</td><td class="py-2.5 text-brand-800 font-bold">{{ $jemaat->email_jemaat ?? '-' }}</td></tr>
                            <tr><td class="py-2.5 font-bold w-1/3 text-xs align-top">Alamat Gedung</td><td class="py-2.5 bg-slate-50 p-3 rounded-lg border border-slate-200 text-xs leading-relaxed">{{ $jemaat->alamat_gereja ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>
            </div>

            {{-- TAB 2: DEMOGRAFI & GRAFIK --}}
            <div x-show="activeTab === 'demografi'" x-cloak>
                <div class="flex flex-col md:flex-row items-center justify-center gap-12 bg-slate-50 p-6 rounded-lg border border-slate-200">
                    <div class="w-full md:w-1/3 flex justify-center">
                        <div style="position: relative; height: 220px; width: 220px;">
                            <canvas id="demografiChart"></canvas>
                        </div>
                    </div>
                    <div class="w-full md:w-1/2 space-y-4">
                        <div class="flex items-center justify-between p-4 bg-white border border-slate-200/80 rounded-2xl shadow-halus">
                            <span class="text-xs font-bold text-slate-700">Laki-Laki</span>
                            <span class="text-lg font-semibold text-slate-900">{{ number_format($realJiwaLaki ?? 0) }} <span class="text-xs text-slate-400 font-normal">Jiwa</span></span>
                        </div>
                        <div class="flex items-center justify-between p-4 bg-white border border-slate-200/80 rounded-2xl shadow-halus">
                            <span class="text-xs font-bold text-slate-700">Perempuan</span>
                            <span class="text-lg font-semibold text-slate-900">{{ number_format($realJiwaPerempuan ?? 0) }} <span class="text-xs text-slate-400 font-normal">Jiwa</span></span>
                        </div>
                    </div>
                </div>

                {{-- Pembagian sektor & unit (PP No. 1 Pasal 22) --}}
                @php $sektorLebih = collect($kkSektor ?? [])->filter(fn ($s) => $s['lebih'] || collect($s['unit'])->contains('lebih', true)); @endphp
                <div class="mt-6">
                    <h4 class="text-xs font-semibold text-slate-500 mb-2">KK per Sektor &amp; Unit Pelayanan</h4>
                    @if($sektorLebih->isNotEmpty())
                        <div class="mb-3 px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">
                            Ada sektor di atas {{ \App\Support\Hitungan::MAKS_KK_SEKTOR }} KK atau unit di atas {{ \App\Support\Hitungan::MAKS_KK_UNIT }} KK.
                            Menurut Tata Gereja (PP No. 1 Pasal 22) sektor/unit tersebut perlu dimekarkan.
                        </div>
                    @endif
                    @forelse($kkSektor ?? [] as $s)
                        <div class="border border-slate-200 rounded-lg mb-2 overflow-hidden">
                            <div class="flex justify-between px-4 py-2 text-xs font-bold {{ $s['lebih'] ? 'bg-red-50 text-red-700' : 'bg-slate-50 text-slate-700' }}">
                                <span>{{ $s['sektor'] }}</span>
                                <span>{{ $s['kk'] }} KK @if($s['lebih']) · melebihi {{ \App\Support\Hitungan::MAKS_KK_SEKTOR }} @endif</span>
                            </div>
                            <div class="px-4 py-2 flex flex-wrap gap-2">
                                @foreach($s['unit'] as $u)
                                    <span class="px-2 py-0.5 rounded border text-xs {{ $u['lebih'] ? 'bg-red-100 border-red-300 text-red-700 font-bold' : 'bg-white border-slate-200 text-slate-600' }}">
                                        {{ $u['unit'] }}: {{ $u['kk'] }} KK
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 italic">Belum ada kepala keluarga aktif yang tercatat.</p>
                    @endforelse
                </div>
            </div>

            {{-- TAB 3: SDM PELAYAN FIRMAN --}}
            <div x-show="activeTab === 'sdm'" x-cloak>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @forelse($jemaat->pendetaDitempatkan as $p)
                    <div class="bg-slate-50 border border-slate-200 p-4 rounded-lg flex items-center gap-4 hover:bg-slate-100 transition shadow-sm">
                        <div class="w-12 h-12 rounded-lg border-2 border-white outline outline-1 outline-slate-300 bg-slate-200 flex items-center justify-center text-slate-800 text-lg font-semibold shadow-sm">
                            {{ substr($p->nama_lengkap, 0, 1) }}
                        </div>
                        <div>
                            <a href="{{ route('admin.kepegawaian.pegawai.show', $p->id) }}" class="text-sm font-semibold text-slate-900 hover:text-brand-800">{{ $p->nama_lengkap }}</a>
                            <p class="text-xs font-mono font-bold text-slate-500 mt-1">NIPG: {{ $p->nipg ?? 'Non-Organik' }}</p>
                        </div>
                    </div>
                    @empty
                    <div class="col-span-2 text-center py-12">
                        <i data-lucide="user-x" class="text-4xl text-slate-300 mb-3 block"></i>
                        <p class="text-xs text-slate-500 font-bold">Kekosongan Personel</p>
                        <p class="text-xs text-slate-400 mt-1 italic">Belum ada SK penempatan pelayan firman organik di jemaat ini.</p>
                    </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('demografiChart');
        if(ctx) {
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Laki-Laki', 'Perempuan'],
                    datasets: [{
                        data: [{{ $realJiwaLaki ?? 0 }}, {{ $realJiwaPerempuan ?? 0 }}],
                        backgroundColor: ['#2563eb', '#db2777'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: { legend: { display: false } }
                }
            });
        }
    });
</script>
@endpush
@endsection