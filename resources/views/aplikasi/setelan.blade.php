@extends('layouts.app')

@section('title', 'Akun dan Aplikasi')

@section('content')
<div class="max-w-2xl mx-auto space-y-5" x-data="setelanAplikasi()" x-init="muat()">
    <div class="card card-body flex items-center justify-between gap-4">
        <div class="min-w-0">
            <p class="font-semibold text-slate-900 truncate">{{ auth()->user()->name }}</p>
            <p class="text-sm text-slate-500 truncate">{{ auth()->user()->email }}</p>
            <p class="text-sm text-slate-500 truncate">{{ auth()->user()->roles->pluck('name')->first() ?? 'Pengguna' }}, {{ $wilayah }}</p>
        </div>
        <a href="{{ route('profile.edit') }}" class="btn-light shrink-0">Ubah profil</a>
    </div>

    {{-- Ukuran tulisan: disimpan di perangkat ini, dipasang oleh layouts/app sebelum halaman digambar. --}}
    <div class="card">
        <div class="card-head"><h2 class="card-title">Ukuran tulisan</h2></div>
        <div class="card-body">
            <div class="grid grid-cols-3 gap-2" role="group" aria-label="Ukuran tulisan">
                @foreach(['biasa' => ['Biasa', '15px'], 'besar' => ['Besar', '18px'], 'sangat-besar' => ['Sangat besar', '21px']] as $kode => [$label, $px])
                    <button type="button" @click="aturTulisan('{{ $kode }}')" :aria-pressed="tulisan === '{{ $kode }}'"
                            class="min-h-[4.5rem] rounded border px-2 py-2 text-center"
                            :class="tulisan === '{{ $kode }}' ? 'border-brand-800 bg-brand-800 text-white' : 'border-slate-300 bg-white text-slate-800'">
                        <span class="block font-semibold leading-tight" style="font-size: {{ $px }}">Aa</span>
                        <span class="block mt-1 text-xs">{{ $label }}</span>
                    </button>
                @endforeach
            </div>
            <p class="hint">Berlaku di perangkat ini saja.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">Bekerja tanpa sinyal</h2></div>
        <div class="card-body space-y-3 text-sm text-slate-600">
            <p>Simpan halaman pendataan saat ada Wi-Fi. Untuk pindai, buka <b>Pindai KK</b> dan <b>Pindai KTP</b> sekali agar pembaca teksnya ikut tersimpan. Data yang disimpan saat sinyal hilang dikirim otomatis begitu sinyal kembali.</p>
            <button type="button" class="btn-primary" @click="siapkan()" :disabled="! online || menyiapkan"
                    x-text="menyiapkan ? 'Menyimpan halaman…' : 'Simpan halaman pendataan'"></button>
            <p x-show="kabar" x-cloak x-text="kabar" :class="gagal ? 'text-rose-700' : 'text-emerald-800'" role="status"></p>
            <dl class="divide-y divide-slate-200 border-t border-slate-200 pt-1">
                <div class="flex justify-between gap-3 py-2"><dt>Halaman tersimpan</dt><dd class="font-semibold text-slate-900" x-text="tersimpan"></dd></div>
                <div class="flex justify-between gap-3 py-2"><dt>Data menunggu dikirim</dt><dd class="font-semibold text-slate-900" x-text="antrean"></dd></div>
                <div class="flex justify-between gap-3 py-2"><dt>Ruang terpakai</dt><dd class="font-semibold text-slate-900" x-text="ruang"></dd></div>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2 class="card-title">Aplikasi</h2></div>
        <div class="divide-y divide-slate-200 text-sm">
            <div class="flex items-center justify-between gap-3 px-5 py-3.5">
                <span>
                    @if($dipakai) Versi terpasang @else Dibuka lewat peramban @endif
                    @if($baru)<span class="block text-xs text-slate-500">Versi {{ $versi }} sudah tersedia</span>
                    @elseif($dipakai)<span class="block text-xs text-slate-500">Ini versi terbaru</span>@endif
                </span>
                @if($baru)<a href="{{ \App\Support\Aplikasi::url($dipakai[0]) }}" class="btn-primary btn-sm">Unduh pembaruan</a>
                @elseif($dipakai)<span class="font-semibold text-slate-900">{{ $dipakai[1] }}</span>
                @else<a href="{{ route('aplikasi.unduh') }}" class="aksi">Unduh aplikasi</a>@endif
            </div>
            <a href="{{ route('admin.panduan.index') }}" class="block px-5 py-3.5 font-medium text-brand-800 active:bg-slate-100">Buku panduan</a>
            @if(\App\Support\Aplikasi::modeInti())
                <a href="{{ route('admin.aplikasi.mode', 'lengkap') }}" class="block px-5 py-3.5 font-medium text-brand-800 active:bg-slate-100">Buka versi lengkap
                    <span class="block text-xs font-normal text-slate-500">Semua menu sesuai hak akses akun Anda</span></a>
            @elseif(($dipakai[0] ?? null) === 'android')
                <a href="{{ route('admin.aplikasi.mode', 'inti') }}" class="block px-5 py-3.5 font-medium text-brand-800 active:bg-slate-100">Kembali ke mode pendataan</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit" class="block w-full px-5 py-3.5 text-left font-medium text-rose-600 active:bg-rose-50">Keluar dari akun
                    <span class="block text-xs font-normal text-slate-500">Salinan halaman dan draf di perangkat ini ikut dihapus. Data yang menunggu dikirim tetap aman.</span></button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function setelanAplikasi() {
        const HALAMAN = @js($halaman);
        return {
            online: navigator.onLine, menyiapkan: false, kabar: '', gagal: false, tersimpan: '0', antrean: '0', ruang: '–',
            tulisan: localStorage.getItem('ukuran-tulisan') || 'biasa',
            async muat() {
                addEventListener('online', () => this.online = true);
                addEventListener('offline', () => this.online = false);
                document.addEventListener('antrean-berubah', () => this.hitung());
                await this.hitung();
            },
            async hitung() {
                try {
                    const c = window.caches ? await caches.open(window.CACHE_HALAMAN) : null;
                    const ada = c ? await Promise.all(HALAMAN.map(u => c.match(u))) : [];
                    this.tersimpan = ada.filter(Boolean).length + ' dari ' + HALAMAN.length;
                    this.antrean = String(window.AntreanLuring ? (await window.AntreanLuring.daftar()).length : 0);
                    const e = navigator.storage && navigator.storage.estimate ? await navigator.storage.estimate() : null;
                    if (e) this.ruang = (e.usage / 1048576).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' MB';
                } catch (e) { /* penyimpanan perangkat ditutup: angka dibiarkan */ }
            },
            aturTulisan(k) {
                this.tulisan = k;
                localStorage.setItem('ukuran-tulisan', k);
                document.documentElement.dataset.tulisan = k;
            },
            async siapkan() {
                this.menyiapkan = true; this.kabar = ''; this.gagal = false;
                try {
                    const c = await caches.open(window.CACHE_HALAMAN);
                    const hasil = await Promise.all(HALAMAN.map(async u => {
                        const r = await fetch(u, { credentials: 'same-origin' });
                        if (! r.ok || r.redirected) return false;
                        await c.put(u, r);
                        return true;
                    }));
                    const n = hasil.filter(Boolean).length;
                    this.gagal = n < HALAMAN.length;
                    this.kabar = this.gagal ? n + ' dari ' + HALAMAN.length + ' halaman tersimpan. Coba lagi untuk sisanya.' : 'Semua halaman pendataan tersimpan di perangkat ini.';
                } catch (e) {
                    this.gagal = true;
                    this.kabar = 'Sinyal terputus saat menyimpan. Coba lagi.';
                } finally {
                    this.menyiapkan = false;
                    this.hitung();
                }
            },
        };
    }
</script>
@endpush
