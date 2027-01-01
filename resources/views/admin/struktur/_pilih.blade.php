{{-- Kotak cari nama. $sumber: pegawai|anggota, $nama: kolom, $url, $saringan: kode => label, $id + $label: pilihan sekarang, $petunjuk. --}}
<div x-data="pilihNama(@js(['url' => $url, 'id' => $id, 'label' => $label]))" x-effect="periksa(sumber === @js($sumber))" @click.outside="buka = false" @keydown.escape="buka = false">
    <input type="hidden" name="{{ $nama }}" :value="id ?? ''" :disabled="sumber !== @js($sumber)">
    <div class="relative">
        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
        <input type="text" x-ref="kotak" x-model="kata" :disabled="sumber !== @js($sumber)" class="input pl-9 pr-20" autocomplete="off"
               role="combobox" aria-autocomplete="list" :aria-expanded="buka" aria-label="{{ $petunjuk }}" placeholder="{{ $petunjuk }}"
               @input="id = null; muat(250)" @focus="muat(0)" @click="buka || muat(0)" @keydown.arrow-down.prevent="geser(1)" @keydown.arrow-up.prevent="geser(-1)" @keydown.enter="enter($event)">
        <button type="button" x-show="kata" x-cloak @click="kosongkan()" class="absolute right-2 top-1/2 -translate-y-1/2 px-2 py-1 text-xs text-slate-500 hover:text-slate-900">Kosongkan</button>
    </div>
    <div x-show="buka" x-cloak class="mt-1 bg-white border border-slate-200 rounded-lg overflow-hidden">
        <div class="flex flex-wrap gap-1 px-2 py-2 border-b border-slate-200">
            @foreach($saringan as $kode => $teks)
                <button type="button" @click="saring = @js($kode); muat(0)" :aria-pressed="saring === @js($kode)" :class="saring === @js($kode) ? 'bg-brand-800 text-white' : 'text-slate-600 hover:bg-slate-100'" class="rounded-lg px-2.5 py-1 text-xs font-medium">{{ $teks }}</button>
            @endforeach
        </div>
        <p x-show="pesan" x-text="pesan" class="px-3 py-2 text-xs text-slate-500"></p>
        <div class="max-h-64 overflow-auto" role="listbox" x-ref="daftar">
            <template x-for="(o, i) in hasil" :key="o.id">
                <button type="button" role="option" @click="pilih(o)" @mousemove="sorot = i" :aria-selected="sorot === i" :class="sorot === i ? 'bg-brand-50' : ''" class="block w-full text-left px-3 py-2 text-sm border-b border-slate-100">
                    <span class="font-medium text-slate-900" x-text="o.teks"></span>
                    <span class="block text-xs text-slate-500" x-text="o.info"></span>
                    <span class="block text-xs text-amber-700" x-show="o.menjabat" x-text="o.menjabat"></span>
                </button>
            </template>
        </div>
    </div>
</div>
