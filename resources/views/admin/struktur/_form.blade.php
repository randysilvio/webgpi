{{-- Formulir jabatan struktur: nama selalu dipilih dari data pegawai/pendeta atau anggota (penatua/diaken). --}}
@php
    $pilihan = \App\Models\StrukturOrganisasi::pilihanJabatan($lingkup, $kodeBadan);
    if ($s) {
        $pilihan = array_unique([...$pilihan, $s->jabatan]);
    } else {
        // Jabatan tunggal yang sudah ada tidak ditawarkan lagi.
        $terpakai = $perBadan->get($kodeBadan, collect())->where('aktif', true)->pluck('jabatan')->diff(\App\Models\StrukturOrganisasi::JABATAN_JAMAK)->all();
        $pilihan = array_diff($pilihan, $terpakai);
    }
    // Isian yang ditolak hanya dikembalikan ke formulir asalnya, bukan ke semua baris.
    $kunci = $s ? 'ubah-'.$s->id : 'baru-'.$kodeBadan;
    $asal = old('_form') === $kunci;
    $isi = fn (string $kolom, $baku) => $asal ? old($kolom, $baku) : $baku;
    $idPegawai = (int) $isi('pegawai_id', $s?->pegawai_id) ?: null;
    $idWarga = (int) $isi('anggota_jemaat_id', $s?->anggota_jemaat_id) ?: null;
    $kantor = $kodeBadan === \App\Models\StrukturOrganisasi::BADAN_KANTOR;
@endphp
<form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" class="grid gap-3 md:grid-cols-6 items-end"
      x-data="{ sumber: @js($idWarga && ! $idPegawai ? 'anggota' : 'pegawai') }">
    @csrf
    @if($metode !== 'POST') @method($metode) @endif
    <input type="hidden" name="badan" value="{{ $kodeBadan }}">
    <input type="hidden" name="_form" value="{{ $kunci }}">

    <div class="md:col-span-2">
        <label class="label">Jabatan</label>
        <select name="jabatan" class="input" required>
            @unless($s)<option value="">Pilih jabatan</option>@endunless
            @foreach($pilihan as $j)<option value="{{ $j }}" @selected($isi('jabatan', $s?->jabatan) === $j)>{{ $j }}</option>@endforeach
        </select>
        @if($asal) @error('jabatan')<p class="field-error">{{ $message }}</p>@enderror @endif
    </div>
    <div class="md:col-span-2">
        <label class="label">{{ $kantor ? 'Wilayah' : 'Bidang' }} @unless($kantor)<span class="font-normal text-slate-400">(opsional)</span>@endunless</label>
        <input type="text" name="bidang" value="{{ $isi('bidang', $s?->bidang) }}" class="input" maxlength="120">
    </div>
    <div>
        <label class="label">Periode</label>
        <div class="flex gap-1">
            <input type="number" name="periode_mulai" value="{{ $isi('periode_mulai', $s?->periode_mulai ?? $periodeBaku?->periode_mulai ?? now()->year) }}" class="input" min="1950" max="{{ now()->year + 10 }}">
            <input type="number" name="periode_selesai" value="{{ $isi('periode_selesai', $s?->periode_selesai ?? $periodeBaku?->periode_selesai ?? now()->year + 5) }}" class="input" min="1950" max="{{ now()->year + 10 }}">
        </div>
    </div>
    <div>
        <label class="label">Urutan</label>
        <input type="number" name="urutan" value="{{ $isi('urutan', $s?->urutan) }}" class="input" min="0" max="9999">
    </div>

    <div class="md:col-span-6 flex flex-wrap gap-4 text-sm">
        <label class="inline-flex items-center gap-1.5"><input type="radio" value="pegawai" x-model="sumber"> Pendeta / pegawai</label>
        <label class="inline-flex items-center gap-1.5"><input type="radio" value="anggota" x-model="sumber"> Majelis / warga jemaat</label>
    </div>

    <div class="md:col-span-4" x-show="sumber === 'pegawai'">
        @include('admin.struktur._pilih', ['sumber' => 'pegawai', 'nama' => 'pegawai_id', 'url' => $urlCari['pegawai'], 'saringan' => $saringan['pegawai'], 'id' => $idPegawai,
            'label' => $idPegawai ? \App\Models\StrukturOrganisasi::namaPegawai($idPegawai === $s?->pegawai_id ? $s->pegawai : \App\Models\Pegawai::find($idPegawai)) : '',
            'petunjuk' => 'Cari nama, NIPG, atau tempat tugas'])
        @if($asal) @error('pegawai_id')<p class="field-error">{{ $message }}</p>@enderror @endif
    </div>
    <div class="md:col-span-4" x-show="sumber === 'anggota'" x-cloak>
        @include('admin.struktur._pilih', ['sumber' => 'anggota', 'nama' => 'anggota_jemaat_id', 'url' => $urlCari['anggota'], 'saringan' => $saringan['anggota'], 'id' => $idWarga,
            'label' => $idWarga ? ($idWarga === $s?->anggota_jemaat_id ? $s->anggota : \App\Support\Wilayah::scopeKolom(\App\Models\AnggotaJemaat::query(), 'jemaat_id', null)->find($idWarga))?->nama_lengkap : '',
            'petunjuk' => 'Cari nama warga atau nomor buku induk'])
        @if($asal) @error('anggota_jemaat_id')<p class="field-error">{{ $message }}</p>@enderror @endif
    </div>
    <div class="md:col-span-6 text-sm">
        <p class="text-xs text-slate-500" x-show="sumber === 'pegawai'">Foto pada bagan diambil dari data pegawai/pendeta.</p>
        <div x-show="sumber === 'anggota'" x-cloak>
            <label class="label">Foto <span class="font-normal text-slate-400">(JPG/PNG, maks. 2 MB, sebaiknya tegak 3×4)</span></label>
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" :disabled="sumber !== 'anggota'">
            @error('foto')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    @if($s?->nama_manual && ! $s->pegawai_id && ! $s->anggota_jemaat_id)
        <p class="md:col-span-6 text-xs text-amber-700">Nama lama (diketik manual): <strong>{{ $s->nama_manual }}</strong>. Pilih dari daftar di atas untuk menggantinya.</p>
    @endif

    <div class="md:col-span-2 flex items-center justify-between gap-2">
        <label class="inline-flex items-center gap-1.5 text-sm"><input type="hidden" name="aktif" value="0"><input type="checkbox" name="aktif" value="1" @checked($isi('aktif', $s?->aktif ?? true))> Aktif</label>
        <button class="btn-primary btn-sm">Simpan</button>
    </div>
</form>

