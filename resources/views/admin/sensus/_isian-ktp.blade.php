{{-- Kotak isian satu kolom KTP (variabel Alpine: k). --}}
<template x-if="JENIS[k]">
    <select :name="`nilai[${k}]`" x-model="ktp[k]" class="input py-1 min-w-[9rem]">
        <option value="">—</option>
        <template x-for="p in PILIHAN[JENIS[k]]" :key="p"><option :value="p" x-text="p" :selected="p === ktp[k]"></option></template>
    </select>
</template>
<template x-if="k === 'tanggal_lahir'">
    <input type="date" :name="`nilai[${k}]`" x-model="ktp[k]" class="input py-1">
</template>
<template x-if="!JENIS[k] && k !== 'tanggal_lahir'">
    <input type="text" :name="`nilai[${k}]`" x-model="ktp[k]" class="input py-1 min-w-[11rem]" :class="k === 'nik' && 'font-mono'"
           :maxlength="k === 'nik' ? 16 : 255" :inputmode="k === 'nik' ? 'numeric' : 'text'">
</template>
<p class="text-xs text-amber-700 mt-1" x-show="k === 'nik' && ktp.nik && ktp.nik.replace(/\D/g,'').length !== 16">NIK harus 16 angka.</p>
<p class="text-[11px] text-slate-500" x-show="k === 'tanggal_lahir' && ktp.dari_nik">diambil dari NIK</p>
