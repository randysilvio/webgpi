{{-- Tombol "Tindakan lain": menu tarik-turun untuk pekerjaan sampingan di kepala halaman rincian. --}}
@props(['label' => 'Tindakan lain'])
<div class="relative" x-data="{ buka: false }" @click.outside="buka = false"
     @keydown.escape.window="if (buka) { buka = false; $refs.tombol.focus() }">
    <button type="button" x-ref="tombol" class="btn-light w-full justify-center" @click="buka = !buka"
            aria-expanded="false" :aria-expanded="buka.toString()">
        {{ $label }}
        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500"></i>
    </button>
    <div x-show="buka" x-cloak x-transition.opacity.duration.120ms @click="buka = false"
         {{ $attributes->merge(['class' => 'isi-tindakan absolute right-0 mt-2 w-64 max-w-[calc(100vw-3rem)] rounded-xl bg-white border border-slate-200 shadow-lg p-1.5 z-30 text-left']) }}>
        {{ $slot }}
    </div>
</div>
