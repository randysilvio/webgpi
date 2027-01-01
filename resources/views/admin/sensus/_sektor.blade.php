{{-- Sektor & unit keluarga, dipilih sebelum foto diambil. --}}
<input type="hidden" name="sektor_pelayanan" :value="nilaiSektor()">
<input type="hidden" name="unit_pelayanan" :value="nilaiUnit()">
<div>
    <label class="label" for="pilih-sektor">Sektor pelayanan @if($sektorPeta)<span class="text-red-600">*</span>@endif</label>
    @if($sektorPeta)
        <select id="pilih-sektor" class="input" x-model="sektorPilih" @change="unitPilih = ''; unitKetik = ''; ingatSektor()">
            <option value="">Pilih sektor</option>
            @foreach($sektorPeta as $s)<option value="{{ $s['nama'] }}">{{ $s['nama'] }}</option>@endforeach
            <option value="+">Ketik nama lain…</option>
            <option value="-">Belum ditentukan</option>
        </select>
        <input type="text" class="input mt-2" x-show="sektorPilih === '+'" x-model="sektorKetik" @change="ingatSektor()" maxlength="50" placeholder="Nama sektor" aria-label="Nama sektor">
    @else
        <input id="pilih-sektor" type="text" class="input" x-model="sektorKetik" @change="ingatSektor()" maxlength="50" placeholder="Kosongkan bila belum ada sektor">
    @endif
</div>
<div>
    <label class="label" for="pilih-unit">Unit pelayanan</label>
    <template x-if="unitDari(sektorPilih).length">
        <select id="pilih-unit" class="input" x-model="unitPilih" @change="ingatSektor()">
            <option value="">Belum ditentukan</option>
            <template x-for="u in unitDari(sektorPilih)" :key="u"><option :value="u" x-text="u" :selected="u === unitPilih"></option></template>
            <option value="+" :selected="unitPilih === '+'">Ketik nama lain…</option>
        </select>
    </template>
    <input type="text" class="input" :class="unitDari(sektorPilih).length && 'mt-2'" x-show="!unitDari(sektorPilih).length || unitPilih === '+'" x-model="unitKetik" @change="ingatSektor()" maxlength="50" placeholder="Nama unit (bila ada)" aria-label="Nama unit">
</div>
