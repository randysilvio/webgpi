{{--
  Keadaan satu orang: tinggal di sini, sektor lain, merantau, atau beda agama.
  Parameter: $o = objek Alpine (mis. 'a'), $nama = ekspresi nama input [keadaan, tempat, sektor, unit], $biasa = pilihan kosong (opsional).
--}}
<select :name="{{ $nama[0] }}" x-model="{{ $o }}.keadaan" class="input py-1 min-w-[15rem]" aria-label="Keterangan">
    @isset($biasa)<option value="" x-show="{{ $biasa }}">Tidak diubah</option>@endisset
    @foreach(\App\Support\Keluarga::KEADAAN as $k => $teks)<option value="{{ $k }}">{{ $teks }}</option>@endforeach
</select>
<template x-if="{{ $o }}.keadaan === 'merantau'">
    <input type="text" :name="{{ $nama[1] }}" x-model="{{ $o }}.tempat_rantau" class="input py-1 mt-1" maxlength="100" placeholder="Kota, mis. Makassar" aria-label="Kota tempat merantau">
</template>
<template x-if="{{ $o }}.keadaan === 'sektor_lain'">
    <div class="mt-1 space-y-1">
        @if($sektorPeta)
            <select :name="{{ $nama[2] }}" x-model="{{ $o }}.sektor_lain" @change="{{ $o }}.unit_lain = ''" class="input py-1" aria-label="Sektor orang ini" required>
                <option value="">Pilih sektor</option>
                @foreach($sektorPeta as $s)<option value="{{ $s['nama'] }}">{{ $s['nama'] }}</option>@endforeach
            </select>
            <template x-if="unitDari({{ $o }}.sektor_lain).length">
                <select :name="{{ $nama[3] }}" x-model="{{ $o }}.unit_lain" class="input py-1" aria-label="Unit orang ini">
                    <option value="">Unit belum ditentukan</option>
                    <template x-for="u in unitDari({{ $o }}.sektor_lain)" :key="u"><option :value="u" x-text="u" :selected="u === {{ $o }}.unit_lain"></option></template>
                </select>
            </template>
        @else
            <input type="text" :name="{{ $nama[2] }}" x-model="{{ $o }}.sektor_lain" class="input py-1" maxlength="50" placeholder="Sektor" required>
            <input type="text" :name="{{ $nama[3] }}" x-model="{{ $o }}.unit_lain" class="input py-1" maxlength="50" placeholder="Unit">
        @endif
    </div>
</template>
