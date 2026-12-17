@extends('layouts.app')

@section('title', 'Beranda Aplikasi')

@php
    $keterangan = [
        'admin.sensus.index' => 'Progres per keluarga, kirim link WhatsApp, tandai sudah benar',
        'admin.sensus.pindai' => 'Foto / PDF Kartu Keluarga → data seisi rumah',
        'admin.sensus.ktp' => 'Foto / PDF KTP → perbarui atau tambah anggota',
        'admin.sensus.antrean' => 'Perubahan kiriman warga yang menunggu persetujuan',
        'admin.anggota-jemaat.index' => 'Cari, lihat, dan ubah data anggota',
        'admin.posts.index' => 'Tulis, ubah, dan setujui berita',
    ];
@endphp

@section('content')
<div class="max-w-2xl mx-auto space-y-5" x-data="berandaAplikasi()" x-init="muat()">
    {{-- Sapaan --}}
    <div class="rounded-2xl bg-brand-800 text-white p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm text-white/70">Selamat melayani,</p>
                <p class="text-lg font-bold truncate">{{ auth()->user()->name }}</p>
                <p class="text-sm text-white/80 truncate">{{ $wilayah }}</p>
            </div>
            <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                  :class="online ? 'bg-emerald-400/20 text-emerald-100' : 'bg-rose-400/25 text-rose-100'">
                <span class="w-2 h-2 rounded-full" :class="online ? 'bg-emerald-300' : 'bg-rose-300'"></span>
                <span x-text="online ? 'Online' : 'Tanpa sinyal'"></span>
            </span>
        </div>

        @if($total)
            <div class="mt-4">
                <div class="flex justify-between text-sm"><span>Sensus {{ now()->year }}</span><span><b>{{ $total->sudah }}</b> / {{ $total->kk }} KK · {{ $total->persen }}%</span></div>
                <div class="mt-1.5 h-2 rounded-full bg-white/20 overflow-hidden"><div class="h-full bg-emas-400" style="width: {{ $total->persen }}%"></div></div>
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
                <button type="button" class="btn-primary btn-sm" @click="kirim()" :disabled="!online"><i data-lucide="upload"></i> Kirim</button>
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
    <div class="grid grid-cols-2 gap-3">
        @foreach($menu as $item)
            @php $jumlah = isset($item['lencana']) ? \App\Support\Menu::lencana($item['lencana']) : 0; @endphp
            <a href="{{ route($item['route']) }}" class="relative rounded-2xl bg-white border border-slate-200 p-4 hover:border-brand-300 active:bg-slate-50 transition flex flex-col gap-2 min-h-[8.5rem]">
                <span class="w-11 h-11 rounded-xl bg-brand-50 text-brand-700 grid place-items-center"><i data-lucide="{{ $item['ikon'] }}" class="w-6 h-6"></i></span>
                <span class="font-semibold text-slate-900 leading-tight">{{ $item['label'] }}</span>
                <span class="text-xs text-slate-500 leading-snug">{{ $keterangan[$item['route']] ?? '' }}</span>
                @if($jumlah > 0)
                    <span class="absolute top-3 right-3 rounded-full bg-emas-100 text-emas-700 text-xs font-bold min-w-[1.6rem] h-6 px-2 grid place-items-center">{{ $jumlah > 99 ? '99+' : $jumlah }}</span>
                @endif
            </a>
        @endforeach
        @if($bolehTambah)
            <a href="{{ route('admin.anggota-jemaat.create') }}" class="rounded-2xl bg-white border border-dashed border-slate-300 p-4 hover:border-brand-300 active:bg-slate-50 transition flex flex-col gap-2 min-h-[8.5rem]">
                <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 grid place-items-center"><i data-lucide="user-plus" class="w-6 h-6"></i></span>
                <span class="font-semibold text-slate-900 leading-tight">Tambah Anggota</span>
                <span class="text-xs text-slate-500 leading-snug">Isi manual bila tidak ada KK/KTP</span>
            </a>
        @endif
    </div>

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

    {{-- Siap tanpa sinyal --}}
    <div class="card card-body text-sm text-slate-600 space-y-2">
        <p class="font-semibold text-slate-800 flex items-center gap-2"><i data-lucide="wifi-off" class="w-4 h-4 text-slate-400"></i> Bekerja tanpa sinyal</p>
        <p>Buka <b>Pindai KK</b> dan <b>Pindai KTP</b> sekali saat ada sinyal (sebaiknya Wi-Fi). Setelah itu pembaca teks tersimpan di HP, dan data yang disimpan saat sinyal hilang dikirim otomatis begitu sinyal kembali.</p>
        <button type="button" class="btn-light btn-sm" @click="siapkan()" :disabled="!online || menyiapkan" x-text="menyiapkan ? 'Menyiapkan…' : (siap ? 'Halaman pendataan sudah tersimpan ✓' : 'Simpan halaman pendataan di HP')"></button>
    </div>

    <p class="text-center text-xs text-slate-400 pb-2">
        SIM GPI Papua · aplikasi pendataan ·
        <a href="{{ route('admin.aplikasi.mode', 'lengkap') }}" class="underline">buka versi lengkap</a>
    </p>
</div>
@endsection

@push('scripts')
<script>
    function berandaAplikasi() {
        return {
            online: navigator.onLine,
            antrean: [],
            menyiapkan: false,
            siap: false,
            halaman: @js(collect($menu)->pluck('route')->map(fn ($r) => route($r))->push(route('admin.aplikasi'))->values()),
            async muat() {
                window.addEventListener('online', () => this.online = true);
                window.addEventListener('offline', () => this.online = false);
                document.addEventListener('antrean-berubah', () => this.segarkan());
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
            // Membuka halaman pendataan di latar agar tersimpan oleh service worker.
            async siapkan() {
                this.menyiapkan = true;
                try {
                    await Promise.all(this.halaman.map(u => fetch(u, { credentials: 'same-origin', mode: 'same-origin' }).then(r => r.ok && caches.open('simgpi-halaman-v4').then(c => c.put(u, r)))));
                    this.siap = true;
                } catch (e) {
                    alert('Sinyal terputus saat menyimpan. Coba lagi.');
                } finally {
                    this.menyiapkan = false;
                }
            },
        };
    }
</script>
@endpush
