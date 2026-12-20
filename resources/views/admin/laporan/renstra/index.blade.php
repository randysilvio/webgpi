@extends('layouts.app')

@section('title', 'Pusat Analisis Rencana Strategis')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="space-y-6">

    {{-- HEADER & PENGATURAN --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
        <div class="bg-slate-100 px-6 py-4 flex flex-col md:flex-row justify-between items-start md:items-center border-b border-slate-200 gap-4">
            <h2 class="text-slate-900 font-semibold text-sm">
                <i data-lucide="filter" class="text-slate-500"></i> Pusat Analisis Rencana Strategis (RENSTRA)
            </h2>
            <a href="{{ route('admin.laporan.renstra.print', request()->all()) }}" target="_blank" class="bg-red-700 hover:bg-red-800 text-white text-xs font-bold px-6 py-2.5 rounded-lg transition flex items-center shadow-sm">
                <i data-lucide="file-text"></i> Ekspor Dokumen Resmi
            </a>
        </div>

        <form method="GET" action="{{ route('admin.laporan.renstra.index') }}" class="p-6 bg-white">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                
                {{-- Kelompok 1: Wilayah --}}
                <div class="space-y-3 lg:border-r border-slate-200 lg:pr-6">
                    <h3 class="text-xs font-semibold text-slate-800 mb-3 border-b border-slate-100 pb-1">Lokasi Pelayanan</h3>
                    <div>
                        <label class="label">Teritorial Klasis</label>
                        <select name="klasis_id" class="input w-full bg-slate-50" onchange="this.form.submit()">
                            <option value="">Semua Teritorial</option>
                            @foreach($filterOptions['klasis'] as $id => $val) 
                                <option value="{{ $id }}" {{ request('klasis_id') == $id ? 'selected' : '' }}>{{ strtoupper($val) }}</option> 
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Unit Jemaat</label>
                        <select name="jemaat_id" class="input w-full bg-slate-50" onchange="this.form.submit()">
                            <option value="">Semua Jemaat</option>
                            @foreach($filterOptions['jemaat'] as $id => $val) 
                                <option value="{{ $id }}" {{ request('jemaat_id') == $id ? 'selected' : '' }}>{{ strtoupper($val) }}</option> 
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Kelompok 2: Demografi --}}
                <div class="space-y-3 lg:border-r border-slate-200 lg:pr-6">
                    <h3 class="text-xs font-semibold text-slate-800 mb-3 border-b border-slate-100 pb-1">Statistik Demografi</h3>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Gender</label>
                            <select name="gender" class="input w-full bg-slate-50">
                                <option value="">Semua</option>
                                <option value="Laki-laki" {{ request('gender') == 'Laki-laki' ? 'selected' : '' }}>Pria</option>
                                <option value="Perempuan" {{ request('gender') == 'Perempuan' ? 'selected' : '' }}>Wanita</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Status KK</label>
                            <select name="status_keluarga" class="input w-full bg-slate-50">
                                <option value="">Semua</option>
                                <option value="Kepala Keluarga" {{ request('status_keluarga') == 'Kepala Keluarga' ? 'selected' : '' }}>K. Keluarga</option>
                                <option value="Istri" {{ request('status_keluarga') == 'Istri' ? 'selected' : '' }}>Istri</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Usia Minimal</label>
                            <input type="number" name="usia_min" value="{{ request('usia_min') }}" class="input w-full bg-slate-50" placeholder="0">
                        </div>
                        <div>
                            <label class="label">Usia Maksimal</label>
                            <input type="number" name="usia_max" value="{{ request('usia_max') }}" class="input w-full bg-slate-50" placeholder="100">
                        </div>
                    </div>
                </div>

                {{-- Kelompok 3: Sosial Ekonomi --}}
                <div class="space-y-3 lg:border-r border-slate-200 lg:pr-6">
                    <h3 class="text-xs font-semibold text-slate-800 mb-3 border-b border-slate-100 pb-1">Kesejahteraan & Profesi</h3>
                    <div>
                        <label class="label">Profesi Utama</label>
                        <select name="pekerjaan" class="input w-full bg-slate-50">
                            <option value="">Semua Kategori Pekerjaan</option>
                            @foreach($filterOptions['pekerjaan'] as $val) 
                                <option value="{{ $val }}" {{ request('pekerjaan') == $val ? 'selected' : '' }}>{{ strtoupper($val) }}</option> 
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Estimasi Pengeluaran / Bulan</label>
                        <select name="penghasilan" class="input w-full bg-slate-50">
                            <option value="">Semua Rentang Ekonomi</option>
                            @foreach($filterOptions['penghasilan'] as $val) 
                                <option value="{{ $val }}" {{ request('penghasilan') == $val ? 'selected' : '' }}>{{ strtoupper($val) }}</option> 
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Kelompok 4: Indikator Infrastruktur & Digital --}}
                <div class="space-y-3">
                    <h3 class="text-xs font-semibold text-slate-800 mb-3 border-b border-slate-100 pb-1">Infrastruktur & Kapabilitas Digital</h3>
                    <div>
                        <label class="label">Konstruksi Rumah Tinggal</label>
                        <select name="kondisi_rumah" class="input w-full bg-slate-50">
                            <option value="">Semua Kondisi Fisik</option>
                            <option value="Permanen" {{ request('kondisi_rumah') == 'Permanen' ? 'selected' : '' }}>Permanen (Layak)</option>
                            <option value="Semi-Permanen" {{ request('kondisi_rumah') == 'Semi-Permanen' ? 'selected' : '' }}>Semi-Permanen</option>
                            <option value="Darurat/Kayu" {{ request('kondisi_rumah') == 'Darurat/Kayu' ? 'selected' : '' }}>Darurat / Kayu</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Variabel Khusus</label>
                        <div class="grid grid-cols-2 gap-3">
                            <select name="digital" class="input w-full bg-slate-50">
                                <option value="">- Status Digital -</option>
                                <option value="HP" {{ request('digital') == 'HP' ? 'selected' : '' }}>Punya Smartphone</option>
                                <option value="Gaptek" {{ request('digital') == 'Gaptek' ? 'selected' : '' }}>Tanpa Gadget</option>
                            </select>
                            <select name="disabilitas" class="input w-full bg-slate-50">
                                <option value="">- Disabilitas -</option>
                                <option value="Ya" {{ request('disabilitas') == 'Ya' ? 'selected' : '' }}>Disabilitas Fisik/Mental</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tombol Aksi --}}
            <div class="mt-8 pt-4 border-t border-slate-200 flex justify-end gap-3">
                @if(count(request()->all()) > 0)
                    <a href="{{ route('admin.laporan.renstra.index') }}" class="px-6 py-2.5 bg-white border border-slate-200/80 text-slate-600 text-xs font-bold rounded-2xl hover:bg-slate-100 transition shadow-halus">
                        Reset Matriks
                    </a>
                @endif
                <button type="submit" class="px-8 py-2.5 bg-brand-800 text-white text-xs font-bold rounded-lg hover:bg-brand-900 transition shadow-sm flex items-center">
                    <i data-lucide="check-check"></i> Kalkulasi Data
                </button>
            </div>
        </form>
    </div>

    {{-- 2. PANEL RINGKASAN METRIK --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500">Total Sensus Jiwa</p>
                <h3 class="text-3xl font-semibold text-slate-900 mt-1">{{ number_format($totalJiwa) }}</h3>
            </div>
            <i data-lucide="users" class="text-3xl text-slate-300"></i>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500">Total Kepala Keluarga</p>
                <h3 class="text-3xl font-semibold text-slate-900 mt-1">{{ number_format($totalKK) }}</h3>
            </div>
            <i data-lucide="home" class="text-3xl text-slate-300"></i>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500">Hunian Permanen (Layak)</p>
                <h3 class="text-3xl font-semibold text-green-800 mt-1">{{ number_format($statsRumah['Permanen'] ?? 0) }}</h3>
            </div>
            <i data-lucide="circle-check" class="text-3xl text-green-200"></i>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-500">Hunian Darurat / Kayu</p>
                <h3 class="text-3xl font-semibold text-red-800 mt-1">{{ number_format($statsRumah['Darurat/Kayu'] ?? 0) }}</h3>
            </div>
            <i data-lucide="triangle-alert" class="text-3xl text-red-200"></i>
        </div>
    </div>

    {{-- 3. VISUALISASI GRAFIK ANALISIS --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Chart 1: Demografi Usia --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-halus">
            <h4 class="font-semibold text-slate-800 text-xs border-b border-slate-200 pb-3 mb-5">Distribusi Kategori Usia</h4>
            <div class="h-64"><canvas id="chartUsia"></canvas></div>
        </div>

        {{-- Chart 2: Pendidikan --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-halus">
            <h4 class="font-semibold text-slate-800 text-xs border-b border-slate-200 pb-3 mb-5">Tingkat Pendidikan Terakhir</h4>
            <div class="h-64"><canvas id="chartPendidikan"></canvas></div>
        </div>

        {{-- Chart 3: Kondisi Rumah (Pie) --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-halus">
            <h4 class="font-semibold text-slate-800 text-xs border-b border-slate-200 pb-3 mb-5">Indikator Kondisi Hunian</h4>
            <div class="h-64 flex justify-center"><canvas id="chartRumah"></canvas></div>
        </div>

        {{-- List: Aset Ekonomi --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-halus">
            <h4 class="font-semibold text-slate-800 text-xs border-b border-slate-200 pb-3 mb-5">Kapital Aset Ekonomi (Sektor Tertinggi)</h4>
            <div class="space-y-5">
                @foreach($statsAset as $aset => $jml)
                <div>
                    <div class="flex justify-between text-xs font-bold mb-1.5">
                        <span class="text-slate-700">{{ $aset }}</span>
                        <span class="text-slate-900 font-mono">{{ $jml }} Unit</span>
                    </div>
                    <div class="w-full bg-slate-200 border border-slate-300 rounded-lg h-3 overflow-hidden">
                        <div class="bg-brand-800 h-3" style="width: {{ ($totalKK > 0) ? ($jml/$totalKK)*100 : 0 }}%"></div>
                    </div>
                </div>
                @endforeach
                @if(empty($statsAset)) <p class="text-xs font-bold text-slate-400 italic text-center py-10">Data aset tidak ditemukan pada parameter ini.</p> @endif
            </div>
        </div>
    </div>

</div>

{{-- SCRIPT CHART --}}
<script>
document.addEventListener("DOMContentLoaded", function() {
    Chart.defaults.font.family = "Arial, sans-serif";
    Chart.defaults.color = '#4b5563';

    // 1. Chart Usia
    new Chart(document.getElementById('chartUsia'), {
        type: 'bar',
        data: {
            labels: @json($statsUsia->keys()),
            datasets: [{
                label: 'Jumlah Penduduk (Jiwa)',
                data: @json($statsUsia->values()),
                backgroundColor: '#1e3a8a', // blue-900
                borderRadius: 2
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });

    // 2. Chart Pendidikan
    new Chart(document.getElementById('chartPendidikan'), {
        type: 'bar',
        data: {
            labels: @json($statsPendidikan->keys()),
            datasets: [{
                label: 'Jumlah Populasi',
                data: @json($statsPendidikan->values()),
                backgroundColor: '#374151', // gray-700
                borderRadius: 2
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false } } }
    });

    // 3. Chart Rumah
    new Chart(document.getElementById('chartRumah'), {
        type: 'doughnut',
        data: {
            labels: @json($statsRumah->keys()),
            datasets: [{
                data: @json($statsRumah->values()),
                backgroundColor: ['#15803d', '#ca8a04', '#b91c1c', '#9ca3af'], // green, yellow, red, gray
                borderWidth: 1,
                borderColor: '#ffffff'
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right' } } }
    });
});
</script>
@endsection