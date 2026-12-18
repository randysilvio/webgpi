{{-- Pengganti foto berita: bidang warna situs dengan logo samar dan huruf awal judul. --}}
@php $hurufAwal = mb_strtoupper(mb_substr(preg_replace('/^[^\p{L}\p{N}]+/u', '', $post->title) ?: $post->title, 0, 1)); @endphp
<div class="absolute inset-0" style="background: radial-gradient(120% 100% at 100% 0%, var(--biru-muda) 0%, var(--biru) 55%, #0b1838 100%)"></div>
<span class="absolute inset-0 grid place-items-center huruf-judul font-black text-white/15 select-none {{ ($besar ?? false) ? 'text-[160px]' : 'text-[56px]' }}" aria-hidden="true">{{ $hurufAwal }}</span>
