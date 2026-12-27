@extends('layouts.app')

@section('title', 'Beranda Aplikasi')

@php
    $keterangan = [
        'admin.sensus.index' => 'Progres dan link WhatsApp',
        'admin.sensus.pindai' => 'Isi data seisi rumah',
        'admin.sensus.ktp' => 'Perbarui satu orang',
        'admin.sensus.antrean' => 'Kiriman dari warga',
        'admin.anggota-jemaat.index' => 'Cari dan ubah data',
        'admin.posts.index' => 'Tulis dan periksa',
    ];
    if ($bolehTambah) {
        $menu = $menu->push(['label' => 'Tambah Anggota', 'ikon' => 'user-plus', 'route' => 'admin.anggota-jemaat.create']);
        $keterangan['admin.anggota-jemaat.create'] = 'Isi tanpa KK atau KTP';
    }
    // Akun tanpa tugas pendataan (mis. pegawai): langsung diarahkan ke menu lengkapnya.
    if ($menu->isEmpty()) {
        $menu = $menu->push(['label' => 'Buka versi lengkap', 'ikon' => 'layout-grid', 'route' => 'admin.aplikasi.mode', 'param' => 'lengkap']);
        $keterangan['admin.aplikasi.mode'] = 'Semua menu akun Anda';
    }
    $menu = $menu->push(['label' => 'Akun dan Aplikasi', 'ikon' => 'settings', 'route' => 'admin.aplikasi.setelan']);
    $keterangan['admin.aplikasi.setelan'] = 'Ukuran tulisan, tanpa sinyal';
@endphp

@section('content')
<div class="max-w-2xl mx-auto space-y-5" x-data="berandaAplikasi()" x-init="muat()">
    {{-- Sapaan --}}
    <div class="relative bg-brand-800 text-white p-5 pl-10">
        <span class="stola absolute inset-y-0 left-3 w-3" aria-hidden="true"></span>
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm text-white/70">Selamat melayani,</p>
                <p class="text-lg font-bold truncate">{{ auth()->user()->name }}</p>
                <p class="text-sm text-white/80 truncate">{{ $wilayah }}</p>
            </div>
            <span class="shrink-0 inline-flex items-center gap-1.5 rounded-[3px] px-2 py-1 text-xs font-semibold"
                  :class="online ? 'bg-white/15 text-white' : 'bg-rose-500 text-white'">
                <span x-text="online ? 'Tersambung' : 'Tanpa sinyal'"></span>
            </span>
        </div>

        @if($total)
            <div class="mt-4">
                <div class="flex justify-between text-sm"><span>Sensus {{ now()->year }}</span><span><b>{{ $total->sudah }}</b> / {{ $total->kk }} KK, {{ $total->persen }}%</span></div>
                <div class="mt-1.5 h-2 bg-white/25 overflow-hidden"><div class="h-full bg-white" style="width: {{ $total->persen }}%"></div></div>
            </div>
        @endif
    </div>

    {{-- Cari anggota --}}
    @if($bolehCari)
        <form action="{{ route('admin.anggota-jemaat.index') }}" method="GET" class="relative">
            <i data-lucide="search" class="w-5 h-5 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="search" name="search" placeholder="Cari nama, NIK, atau No. KK" enterkeyhint="search"
                   class="w-full h-12 pl-12 pr-4 rounded-xl border-slate-200 bg-white text-[15px] focus:border-brand-500 focus:ring-brand-500/20 focus:ring-4">
        </form>
    @endif

    {{-- Antrean data di perangkat --}}
    <template x-if="antrean.length">
        <div class="card">
            <div class="card-head flex items-center justify-between gap-2">
                <h2 class="card-title">Data tersimpan di perangkat (<span x-text="antrean.length"></span>)</h2>
                <button type="button" class="btn-primary btn-sm" @click="kirim()" :disabled="!online">Kirim</button>
            </div>
            <ul class="divide-y divide-slate-100">
                <template x-for="item in antrean" :key="item.id">
                    <li class="px-4 py-3 flex items-start gap-3">
                        <i :data-lucide="item.status === 'gagal' ? 'circle-alert' : 'clock'" class="w-5 h-5 mt-0.5 shrink-0" :class="item.status === 'gagal' ? 'text-rose-500' : 'text-amber-500'"></i>
                        <div class="flex-1 min-w-0 text-sm">
                            <p class="font-semibold text-slate-800 truncate" x-text="item.label + (item.ringkas ? ' · ' + item.ringkas : '')"></p>
                            <p class="text-xs text-slate-500" x-text="new Date(item.timestamp).toLocaleString('id-ID')"></p>
                            <p x-show="item.status === 'gagal'" class="text-xs text-rose-700 mt-1" x-text="'Ditolak: ' + item.pesan"></p>
                        </div>
                        <button type="button" class="text-xs text-slate-400 hover:text-rose-600 shrink-0" @click="buang(item)">Hapus</button>
                    </li>
                </template>
            </ul>
            <p class="px-4 pb-3 text-xs text-slate-500" x-show="antrean.some(i => i.status === 'gagal')">
                Data yang ditolak tidak dikirim ulang otomatis. Perbaiki lewat pindai/isi ulang, lalu hapus dari daftar ini; atau <button type="button" class="underline" @click="kirimUlang()">coba kirim ulang</button>.
            </p>
        </div>
    </template>

    {{-- Pekerjaan utama --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 border-l border-t border-slate-200 bg-white">
        @foreach($menu as $item)
            @php $jumlah = isset($item['lencana']) ? \App\Support\Menu::lencana($item['lencana']) : 0; @endphp
            <a href="{{ route($item['route'], $item['param'] ?? []) }}" class="relative border-r border-b border-slate-200 p-4 min-h-[7rem] hover:bg-slate-50 active:bg-brand-50">
                <i data-lucide="{{ $item['ikon'] }}" class="w-6 h-6 text-brand-700"></i>
                <span class="block mt-2.5 font-semibold leading-snug text-brand-800">{{ $item['label'] }}</span>
                <span class="block mt-0.5 text-xs text-slate-600">{{ $keterangan[$item['route']] ?? '' }}</span>
                @if($jumlah > 0)
                    <span class="absolute top-3.5 right-3.5 rounded-[3px] bg-rose-500 text-white text-xs font-bold min-w-[1.6rem] h-6 px-1.5 grid place-items-center">{{ $jumlah > 99 ? '99+' : $jumlah }}</span>
                @endif
            </a>
        @endforeach
        @if($menu->count() % 2)<span class="border-r border-b border-slate-200 bg-slate-50 sm:hidden" aria-hidden="true"></span>@endif
    </div>

    {{-- Anggota yang terakhir dibuka di perangkat ini --}}
    @if($bolehCari)
        <template x-if="terakhir.length">
            <div class="card">
                <div class="card-head"><h2 class="card-title">Terakhir dibuka</h2></div>
                <ul class="divide-y divide-slate-200">
                    <template x-for="a in terakhir" :key="a.id">
                        <li><a :href="a.url" class="flex justify-between gap-3 px-5 py-3 text-sm active:bg-slate-100">
                            <span class="font-medium text-slate-900 truncate" x-text="a.nama"></span><span class="shrink-0 text-slate-500" x-text="a.ket"></span></a></li>
                    </template>
                </ul>
            </div>
        </template>
    @endif

    {{-- Perlu disapa: ulang tahun dan HUT nikah 7 hari ke depan --}}
    @if($ulangTahun->isNotEmpty() || $hutNikah->isNotEmpty())
        <div class="card">
            <div class="card-head"><h2 class="card-title">Ulang tahun 7 hari ke depan</h2></div>
            <ul class="divide-y divide-slate-200 text-sm">
                @foreach($ulangTahun as $a)
                    @php $wa = \App\Support\Keluarga::nomorWa($a->telepon); @endphp
                    <li class="flex items-center gap-3 px-5 py-3">
                        <a href="{{ route('admin.anggota-jemaat.show', $a->id) }}" class="flex-1 min-w-0">
                            <span class="block font-medium text-slate-900 truncate">{{ $a->nama_lengkap }}</span>
                            <span class="block text-slate-500">{{ $a->hari->isToday() ? 'Hari ini' : $a->hari->locale('id')->isoFormat('dddd, D MMM') }}, {{ $a->usia_baru }} tahun</span>
                        </a>
                        @if($wa)
                            <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Syalom, selamat ulang tahun ke-'.$a->usia_baru.' untuk '.$a->nama_lengkap.'. Tuhan Yesus memberkati. Salam dari '.$wilayah.'.') }}" target="_blank" rel="noopener" class="btn-light btn-sm shrink-0">Ucapkan</a>
                        @endif
                    </li>
                @endforeach
                @foreach($hutNikah as $n)
                    <li class="px-5 py-3">
                        <span class="block font-medium text-slate-900">{{ $n->suami->nama_lengkap ?? '-' }} &amp; {{ $n->istri->nama_lengkap ?? '-' }}</span>
                        <span class="block text-slate-500">HUT pernikahan ke-{{ $n->tahun_ke }}, {{ $n->tanggal_nikah->locale('id')->isoFormat('D MMM') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Data yang perlu dilengkapi --}}
    @if($pengingat->isNotEmpty())
        <div class="card">
            <div class="card-head"><h2 class="card-title">Perlu diperiksa</h2></div>
            <ul class="divide-y divide-slate-200 text-sm">
                @foreach($pengingat->take(5) as $p)
                    <li><a href="{{ $p['url'] }}" class="flex items-center gap-3 px-5 py-3 active:bg-slate-100">
                        <span class="flex-1 text-slate-700">{{ $p['label'] }}</span>
                        <span class="badge-netral">{{ number_format($p['jumlah'], 0, ',', '.') }}</span></a></li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Progres per kelompok --}}
    @if($progres->count() > 1)
        <div class="card">
            <div class="card-head"><h2 class="card-title">Progres sensus {{ now()->year }}</h2></div>
            <div class="card-body space-y-3">
                @foreach($progres->sortBy('persen')->take(8) as $p)
                    <div>
                        <div class="flex justify-between text-sm"><span class="truncate pr-2">{{ $p->nama }}</span><span class="text-slate-500 shrink-0">{{ $p->sudah }}/{{ $p->kk }} · {{ $p->persen }}%</span></div>
                        <div class="mt-1 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full bg-brand-600" style="width: {{ $p->persen }}%"></div></div>
                    </div>
                @endforeach
                @if($progres->count() > 8)<p class="text-xs text-slate-500">Menampilkan 8 dengan progres terendah. Selengkapnya di menu Sensus.</p>@endif
            </div>
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    function berandaAplikasi() {
        return {
            online: navigator.onLine,
            antrean: [],
            terakhir: [],
            async muat() {
                window.addEventListener('online', () => this.online = true);
                window.addEventListener('offline', () => this.online = false);
                document.addEventListener('antrean-berubah', () => this.segarkan());
                try { this.terakhir = JSON.parse(localStorage.getItem('anggota-terakhir:' + window.PENGGUNA) || '[]'); } catch (e) { /* rusak/ditutup */ }
                await this.segarkan();
            },
            async segarkan() {
                if (!window.AntreanLuring) return;
                this.antrean = (await window.AntreanLuring.daftar()).sort((a, b) => b.timestamp - a.timestamp);
                this.$nextTick(() => window.lucide && lucide.createIcons());
            },
            kirim() { window.AntreanLuring && window.AntreanLuring.kirim(); },
            kirimUlang() { window.AntreanLuring && window.AntreanLuring.kirimUlang(); },
            async buang(item) {
                if (!confirm('Hapus data ini dari perangkat? Data yang belum terkirim akan hilang.')) return;
                await window.AntreanLuring.hapus(item.id);
            },
        };
    }
</script>
@endpush
