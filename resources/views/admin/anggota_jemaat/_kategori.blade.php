{{--
    Kategori keanggotaan (dipakai formulir tambah & ubah anggota).
    Variabel: $anggota (null saat tambah), $pendetaList (Pegawai berjenis Pendeta).
--}}
@php
    $kategoriAwal = old('kategori_keanggotaan', $anggota->kategori_keanggotaan ?? 'Anggota');
@endphp
<div class="col-span-full rounded-lg border border-slate-200 p-4" x-data="{ kategori: @js($kategoriAwal) }">
    <div class="grid gap-4 md:grid-cols-3">
        <div>
            <label class="label" for="kategori_keanggotaan">Kategori keanggotaan</label>
            <select id="kategori_keanggotaan" name="kategori_keanggotaan" x-model="kategori" class="input">
                <option value="Anggota">Anggota jemaat</option>
                <option value="Jemaat Tamu">Jemaat tamu</option>
                <option value="Keluarga Pendeta">Keluarga pendeta</option>
            </select>
            @error('kategori_keanggotaan')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="md:col-span-2" x-show="kategori === 'Jemaat Tamu'" x-cloak>
            <label class="label" for="keterangan_kategori">Gereja / jemaat asal</label>
            <input id="keterangan_kategori" type="text" name="keterangan_kategori" maxlength="255" class="input"
                   value="{{ old('keterangan_kategori', ($anggota->kategori_keanggotaan ?? null) === 'Jemaat Tamu' ? $anggota->keterangan_kategori : '') }}"
                   placeholder="Mis. GKI Jemaat Elim Abepura (mahasiswa)" :disabled="kategori !== 'Jemaat Tamu'">
            @error('keterangan_kategori')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="md:col-span-2" x-show="kategori === 'Keluarga Pendeta'" x-cloak>
            <label class="label" for="pegawai_id">Pendeta</label>
            <select id="pegawai_id" name="pegawai_id" class="input" :disabled="kategori !== 'Keluarga Pendeta'">
                <option value="">Pilih pendeta</option>
                @foreach($pendetaList as $p)
                    <option value="{{ $p->id }}" @selected((int) old('pegawai_id', $anggota->pegawai_id ?? 0) === $p->id)>
                        {{ trim(($p->gelar_depan ? $p->gelar_depan.' ' : '').$p->nama_lengkap.($p->gelar_belakang ? ', '.$p->gelar_belakang : '')) }}{{ $p->jemaat ? ' · Jemaat '.preg_replace('/^Jemaat\s+/i', '', $p->jemaat->nama_jemaat) : '' }}
                    </option>
                @endforeach
            </select>
            @error('pegawai_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <p class="mt-3 text-xs text-slate-500" x-show="kategori !== 'Anggota'" x-cloak>
        Tercatat dan dilayani, tetapi <strong>tidak dihitung</strong> dalam jumlah jiwa/KK jemaat (dasar sentralisasi).
        <span x-show="kategori === 'Keluarga Pendeta'">Ikut pindah otomatis saat pendeta dimutasi.</span>
        Perubahan kategori tercatat dan tampil di laporan sinode.
    </p>
</div>
