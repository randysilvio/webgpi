@extends('layouts.app')

@section('title', 'Pangkalan Data Kategorial')

@section('content')
<div class="space-y-6">

    {{-- 1. HEADER & TOOLS --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-halus flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Laporan Agregat Demografi</h2>
            <p class="text-xs text-slate-600 mt-1">Anggota wadah diambil dari data anggota jemaat aktif sesuai usia dan jenis kelamin wadah. Angka resmi hanya menghitung kategori Anggota; jemaat tamu dan keluarga pendeta ditampilkan terpisah.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.wadah.statistik.print', request()->all()) }}" target="_blank" class="bg-brand-800 hover:bg-brand-900 text-white px-6 py-2.5 rounded-lg text-xs font-bold shadow-sm transition flex items-center justify-center">
                <i data-lucide="printer"></i> Cetak Dokumen PDF
            </a>
        </div>
    </div>

    {{-- FILTER SEARCH --}}
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 shadow-sm">
        <form method="GET" action="{{ route('admin.wadah.statistik.index') }}" class="w-full flex flex-col md:flex-row gap-4">
            
            {{-- Filter Klasis --}}
            @if(\App\Support\Wilayah::isSinode())
                <div class="w-full md:w-64 flex-shrink-0">
                    <select name="klasis_id" class="input w-full font-bold" onchange="this.form.submit()">
                        <option value="">- Seluruh Wilayah Sinode -</option>
                        @foreach($klasisList as $klasis)
                            <option value="{{ $klasis->id }}" {{ request('klasis_id') == $klasis->id ? 'selected' : '' }}>
                                {{ $klasis->nama_klasis }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            {{-- Filter Jemaat --}}
            @if(in_array(\App\Support\Wilayah::level(), ['sinode','klasis']))
                <div class="w-full md:w-64 flex-shrink-0">
                    <select name="jemaat_id" class="input w-full font-bold" onchange="this.form.submit()">
                        <option value="">- Seluruh Jemaat -</option>
                        @foreach($jemaatList as $jemaat)
                            <option value="{{ $jemaat->id }}" {{ request('jemaat_id') == $jemaat->id ? 'selected' : '' }}>
                                {{ $jemaat->nama_jemaat }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="flex-grow"></div>

            {{-- Tombol Reset --}}
            <div class="flex-shrink-0">
                <a href="{{ route('admin.wadah.statistik.index') }}" class="w-full bg-white border border-slate-200/80 hover:bg-slate-100 text-slate-700 px-6 py-2.5 rounded-2xl text-xs font-bold transition flex items-center justify-center shadow-halus">
                    <i data-lucide="undo-2"></i> Reset Parameter
                </a>
            </div>
            
            <button type="submit" class="hidden">Saring</button>
        </form>
    </div>

    {{-- 2. DASHBOARD GRAFIK --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Pie Chart --}}
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus">
            <h3 class="text-xs font-semibold text-slate-800 mb-4 border-b border-slate-200 pb-2">Komposisi Keanggotaan</h3>
            <div class="relative h-64">
                <canvas id="wadahPieChart"></canvas>
            </div>
        </div>

        {{-- Bar Chart --}}
        <div class="lg:col-span-2 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus">
            <h3 class="text-xs font-semibold text-slate-800 mb-4 border-b border-slate-200 pb-2">Distribusi Populasi Berdasarkan Usia</h3>
            <div class="relative h-64">
                <canvas id="wadahBarChart"></canvas>
            </div>
        </div>
    </div>

    {{-- 3. KARTU DETAIL DEMOGRAFI KATEGORIAL --}}
    <div class="mt-8">
        <h3 class="text-xs font-semibold text-slate-900 mb-4 flex items-center border-b border-slate-200 pb-2">
            Matriks Rincian Demografi
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6">
            @foreach($statistik as $stat)
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus hover:shadow transition flex flex-col h-full overflow-hidden" style="border-top: 4px solid {{ $stat['warna'] }};">
                    <div class="p-4 flex flex-col flex-grow bg-slate-50/50">
                        {{-- Header Kartu --}}
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h4 class="font-semibold text-sm text-slate-900 leading-tight">{{ $stat['nama'] }}</h4>
                                <span class="text-xs font-bold text-slate-600 bg-white px-2 py-0.5 rounded-lg mt-1.5 inline-block border border-slate-300">
                                    USIA: {{ $stat['range'] }}
                                </span>
                            </div>
                            <div class="text-right">
                                <span class="block text-xl font-mono font-semibold text-slate-900">{{ number_format($stat['total']) }}</span>
                                <span class="text-[10px] text-slate-500 font-semibold">jiwa dihitung</span>
                            </div>
                        </div>

                        <div class="border-t border-slate-200 mb-3"></div>

                        {{-- Gender Stats --}}
                        <div class="space-y-2 mb-4">
                            <div class="flex justify-between text-xs text-slate-800 font-bold">
                                <span class="flex items-center">Laki-laki</span>
                                <span>{{ number_format($stat['laki']) }}</span>
                            </div>
                            <div class="flex justify-between text-xs text-slate-800 font-bold">
                                <span class="flex items-center">Perempuan</span>
                                <span>{{ number_format($stat['perempuan']) }}</span>
                            </div>
                            {{-- Mini Bar Gender --}}
                            <div class="w-full bg-slate-300 rounded-lg h-1.5 flex overflow-hidden mt-2 border border-slate-400">
                                <div class="bg-brand-800 h-1.5" style="width: {{ $stat['persen_laki'] }}%"></div>
                                <div class="bg-pink-700 h-1.5" style="width: {{ $stat['persen_perempuan'] }}%"></div>
                            </div>
                        </div>

                        @if($stat['dilayani_lain'] > 0)
                            <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2 py-1 mb-3">+{{ number_format($stat['dilayani_lain']) }} dilayani (tamu / keluarga pendeta), tidak dihitung</p>
                        @endif

                        {{-- Sidi Stats --}}
                        <div class="grid grid-cols-2 gap-3 mt-auto pt-3 border-t border-slate-200">
                            <div class="bg-green-50 p-2 border border-green-300 text-center rounded-lg">
                                <span class="block text-xs font-mono font-semibold text-green-800">{{ number_format($stat['sidi']) }}</span>
                                <span class="block text-[8px] font-bold text-green-700 mt-0.5">Telah Sidi</span>
                            </div>
                            <div class="bg-white p-2 border border-slate-300 text-center rounded-lg">
                                <span class="block text-xs font-mono font-semibold text-slate-700">{{ number_format($stat['belum_sidi']) }}</span>
                                <span class="block text-[8px] font-bold text-slate-500 mt-0.5">Belum Sidi</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const labels = @json($chartLabels);
        const data = @json($chartData);
        const colors = @json($chartColors);

        Chart.defaults.font.family = "'Arial', sans-serif";
        Chart.defaults.color = '#4b5563';

        new Chart(document.getElementById('wadahPieChart').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{ data: data, backgroundColor: colors, borderWidth: 1, borderColor: '#ffffff', hoverOffset: 4 }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 8, font: { size: 10 } } } },
                cutout: '70%'
            }
        });

        new Chart(document.getElementById('wadahBarChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{ 
                    label: 'Populasi Umat', 
                    data: data, 
                    backgroundColor: colors, 
                    borderRadius: 2,
                    barThickness: 30
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { borderDash: [2, 2], color: '#e5e7eb' }, ticks: { font: { size: 10, weight: 'bold' } } },
                    x: { grid: { display: false }, ticks: { font: { size: 10, weight: 'bold' } } }
                }
            }
        });
    });
</script>
@endpush