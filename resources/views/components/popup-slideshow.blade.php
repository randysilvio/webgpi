@props(['popups', 'tempat' => 'publik'])
{{--
    Popup pengumuman bergilir (Panel Tampilan → Popup). Muncul sekali sehari per pengunjung untuk kumpulan popup yang sama;
    bergeser otomatis, bisa digeser jari, panah, titik, dan tombol Esc untuk menutup.
--}}
@php
    $jeda = max(3, (int) (\App\Support\Tema::pengaturan()['popup_jeda'] ?? 6));
    $slide = collect($popups)->map(fn ($p) => [
        'id' => $p->id,
        'judul' => $p->judul,
        'gambar' => asset('storage/'.$p->gambar_path),
        'tautan' => $p->tautan ?? null,
        'transparan' => \App\Support\Tema::transparan($p->gambar_path),
    ])->values();
@endphp
@if($slide->isNotEmpty())
<div x-data="popupBergilir(@js($slide), @js($tempat), {{ $jeda }})" x-init="mulai()" x-show="buka" x-cloak
     x-transition.opacity.duration.250ms
     @keydown.escape.window="tutup()" @keydown.arrow-right.window="buka && geser(1)" @keydown.arrow-left.window="buka && geser(-1)"
     class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/75 backdrop-blur-sm p-4"
     @click.self="tutup()" role="dialog" aria-modal="true" aria-label="Pengumuman">
    <div class="relative w-full max-w-5xl" @mouseenter="jeda = true" @mouseleave="jeda = false"
         @touchstart.passive="mulaiX = $event.touches[0].clientX; jeda = true"
         @touchend="jeda = false; if (mulaiX !== null) { const d = $event.changedTouches[0].clientX - mulaiX; if (Math.abs(d) > 45) geser(d < 0 ? 1 : -1); mulaiX = null }">
        <button type="button" @click="tutup()" class="absolute -top-3 -right-3 z-20 grid place-items-center h-10 w-10 rounded-full bg-white text-slate-800 shadow-lg hover:bg-slate-100 text-2xl leading-none" aria-label="Tutup">&times;</button>

        <template x-for="(s, i) in slide" :key="s.id">
            <figure x-show="aktif === i" x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 scale-[.98]" x-transition:enter-end="opacity-100 scale-100" class="text-center">
                <a :href="s.tautan || null" :target="s.tautan ? '_blank' : null" rel="noopener" class="relative inline-block max-w-full" :class="s.tautan ? 'cursor-pointer' : 'cursor-default'" @click="if (! s.tautan) $event.preventDefault()">
                    {{-- Gambar biasa: kartu bersudut bulat. PNG/WebP transparan: tanpa kotak, melayang dengan bayangan mengikuti bentuknya. --}}
                    <span x-show="s.transparan" class="popup-sinar" aria-hidden="true"></span>
                    <img :src="s.gambar" :alt="s.judul" class="relative mx-auto max-w-full max-h-[82vh] object-contain"
                         :class="s.transparan ? 'popup-melayang' : 'rounded-2xl shadow-2xl bg-white'">
                </a>
                <figcaption class="mt-3 flex flex-wrap items-center justify-center gap-3 text-white">
                    <span class="text-sm sm:text-base font-semibold" x-text="s.judul"></span>
                    <a x-show="s.tautan" :href="s.tautan" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-full bg-white px-3 py-1 text-xs font-bold text-slate-900 hover:bg-slate-100">Selengkapnya &rarr;</a>
                </figcaption>
            </figure>
        </template>

        <template x-if="slide.length > 1">
            <div>
                <button type="button" @click="geser(-1)" class="absolute left-2 top-[calc(50%-28px)] -translate-y-1/2 grid place-items-center h-10 w-10 rounded-full bg-white/90 text-slate-900 shadow hover:bg-white text-xl" aria-label="Sebelumnya">&lsaquo;</button>
                <button type="button" @click="geser(1)" class="absolute right-2 top-[calc(50%-28px)] -translate-y-1/2 grid place-items-center h-10 w-10 rounded-full bg-white/90 text-slate-900 shadow hover:bg-white text-xl" aria-label="Berikutnya">&rsaquo;</button>
                <div class="mt-3 flex items-center justify-center gap-2">
                    <template x-for="(s, i) in slide" :key="'t' + s.id">
                        <button type="button" @click="ke(i)" class="h-2.5 rounded-full transition-all" :class="aktif === i ? 'w-7 bg-white' : 'w-2.5 bg-white/45 hover:bg-white/70'" :aria-label="'Pengumuman ' + (i + 1)"></button>
                    </template>
                    <span class="ml-2 text-xs text-white/70" x-text="(aktif + 1) + ' / ' + slide.length"></span>
                </div>
            </div>
        </template>
    </div>
</div>
@once
@push('scripts')
<style>
    .popup-melayang { filter: drop-shadow(0 18px 30px rgba(0,0,0,.45)) drop-shadow(0 2px 6px rgba(0,0,0,.3)); animation: popup-melayang 5s ease-in-out infinite; }
    @keyframes popup-melayang { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
    .popup-sinar { position: absolute; left: 50%; top: 50%; width: min(80vw, 680px); aspect-ratio: 1; transform: translate(-50%, -50%); border-radius: 50%;
        background: radial-gradient(circle, rgba(255,255,255,.28) 0%, rgba(255,255,255,.08) 40%, transparent 70%); pointer-events: none; animation: popup-sinar 6s ease-in-out infinite; }
    @keyframes popup-sinar { 0%, 100% { opacity: .7; transform: translate(-50%, -50%) scale(.95); } 50% { opacity: 1; transform: translate(-50%, -50%) scale(1.05); } }
    @media (prefers-reduced-motion: reduce) { .popup-melayang, .popup-sinar { animation: none; } }
</style>
<script>
function popupBergilir(slide, tempat, jedaDetik) {
    return {
        slide, aktif: 0, buka: false, jeda: false, mulaiX: null, pewaktu: null,
        kunci: 'popup.' + tempat,
        tanda() { return new Date().toISOString().slice(0, 10) + ':' + slide.map(s => s.id).join('-'); },
        mulai() {
            // Sekali sehari untuk kumpulan popup yang sama; popup baru akan muncul lagi.
            const pratinjau = new URLSearchParams(location.search).has('pratinjau_popup');
            if (! pratinjau && localStorage.getItem(this.kunci) === this.tanda()) return;
            setTimeout(() => { this.buka = true; this.putar(); }, 600);
        },
        putar() {
            clearInterval(this.pewaktu);
            if (this.slide.length < 2) return;
            this.pewaktu = setInterval(() => { if (! this.jeda && this.buka) this.geser(1); }, jedaDetik * 1000);
        },
        geser(n) { this.aktif = (this.aktif + n + this.slide.length) % this.slide.length; },
        ke(i) { this.aktif = i; this.putar(); },
        tutup() { this.buka = false; clearInterval(this.pewaktu); localStorage.setItem(this.kunci, this.tanda()); },
    };
}
</script>
@endpush
@endonce
@endif
