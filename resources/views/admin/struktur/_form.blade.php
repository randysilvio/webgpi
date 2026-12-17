{{-- Formulir jabatan struktur: nama selalu dipilih dari data pegawai/pendeta atau anggota (penatua/diaken). --}}
<form method="POST" action="{{ $aksi }}" class="grid gap-3 md:grid-cols-6 items-end"
      x-data="{ sumber: @js($s?->anggota_jemaat_id ? 'anggota' : 'pegawai') }">
    @csrf
    @if($metode !== 'POST') @method($metode) @endif
    <input type="hidden" name="badan" value="{{ $kodeBadan }}">

    <div class="md:col-span-2">
        <label class="label">Jabatan</label>
        <input type="text" name="jabatan" value="{{ old('jabatan', $s?->jabatan) }}" class="input" required maxlength="80" list="daftar-jabatan" placeholder="mis. Wakil Ketua I">
    </div>
    <div class="md:col-span-2">
        <label class="label">Bidang <span class="font-normal text-slate-400">(opsional)</span></label>
        <input type="text" name="bidang" value="{{ old('bidang', $s?->bidang) }}" class="input" maxlength="120">
    </div>
    <div>
        <label class="label">Periode</label>
        <div class="flex gap-1">
            <input type="number" name="periode_mulai" value="{{ old('periode_mulai', $s?->periode_mulai ?? $periodeBaku?->periode_mulai ?? now()->year) }}" class="input" min="1950" max="{{ now()->year + 10 }}">
            <input type="number" name="periode_selesai" value="{{ old('periode_selesai', $s?->periode_selesai ?? $periodeBaku?->periode_selesai ?? now()->year + 5) }}" class="input" min="1950" max="{{ now()->year + 10 }}">
        </div>
    </div>
    <div>
        <label class="label">Urutan</label>
        <input type="number" name="urutan" value="{{ old('urutan', $s?->urutan) }}" class="input" min="0" max="9999">
    </div>

    <div class="md:col-span-6 flex flex-wrap gap-4 text-sm">
        <label class="inline-flex items-center gap-1.5"><input type="radio" value="pegawai" x-model="sumber"> Pendeta / pegawai</label>
        <label class="inline-flex items-center gap-1.5"><input type="radio" value="anggota" x-model="sumber"> Majelis / warga jemaat</label>
    </div>

    <div class="md:col-span-4" x-show="sumber === 'pegawai'">
        <select name="pegawai_id" class="input" :disabled="sumber !== 'pegawai'">
            <option value="">— pilih pendeta / pegawai —</option>
            @foreach($opsiPegawai as $o)<option value="{{ $o['id'] }}" @selected(old('pegawai_id', $s?->pegawai_id) == $o['id'])>{{ $o['teks'] }}</option>@endforeach
        </select>
        @error('pegawai_id')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    {{-- Kotak cari warga: ketik 2 huruf nama, pilih dari hasil. --}}
    <div class="md:col-span-4 relative" x-show="sumber === 'anggota'" x-cloak
         x-data="{ kata: @js($s?->anggota ? $s->anggota->nama_lengkap : ''), id: @js($s?->anggota_jemaat_id), hasil: [], buka: false, memuat: false,
            async cari() {
                this.id = null;
                if (this.kata.trim().length < 2) { this.hasil = []; return; }
                this.memuat = true;
                const r = await fetch(@js($urlCariWarga) + '&q=' + encodeURIComponent(this.kata.trim()), { headers: { 'Accept': 'application/json' } });
                this.hasil = r.ok ? await r.json() : [];
                this.memuat = false; this.buka = true;
            },
            pilih(o) { this.id = o.id; this.kata = o.teks; this.buka = false; } }"
         @click.outside="buka = false">
        <input type="hidden" name="anggota_jemaat_id" :value="id ?? ''" :disabled="sumber !== 'anggota'">
        <div class="relative">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" x-model="kata" @input.debounce.300ms="cari()" @focus="hasil.length && (buka = true)" class="input pl-9" placeholder="Ketik nama warga (min. 2 huruf)…" autocomplete="off">
        </div>
        <p class="text-xs mt-1" :class="id ? 'text-green-700' : 'text-slate-400'" x-text="id ? 'Terpilih ✓' : 'Majelis jemaat, atau warga yang dipilih/mumpuni.'"></p>
        <div x-show="buka" class="absolute z-20 mt-1 w-full bg-white border border-slate-200 rounded-lg shadow-lg max-h-64 overflow-auto">
            <template x-for="o in hasil" :key="o.id">
                <button type="button" @click="pilih(o)" class="w-full text-left px-3 py-2 text-sm hover:bg-brand-50 border-b border-slate-100">
                    <span x-text="o.teks"></span> <span class="text-xs text-slate-500" x-text="o.info"></span>
                </button>
            </template>
            <p x-show="!memuat && hasil.length === 0" class="px-3 py-2 text-xs text-slate-500">Tidak ditemukan. Pastikan warga sudah terdaftar sebagai anggota aktif.</p>
        </div>
    </div>
    @if($s?->nama_manual && ! $s->pegawai_id && ! $s->anggota_jemaat_id)
        <p class="md:col-span-6 text-xs text-amber-700">Nama lama (diketik manual): <strong>{{ $s->nama_manual }}</strong>. Pilih dari daftar di atas untuk menggantinya.</p>
    @endif

    <div class="md:col-span-2 flex items-center justify-between gap-2">
        <label class="inline-flex items-center gap-1.5 text-sm"><input type="hidden" name="aktif" value="0"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $s?->aktif ?? true))> Aktif</label>
        <button class="btn-primary btn-sm"><i data-lucide="save"></i> Simpan</button>
    </div>
</form>

@once
    <datalist id="daftar-jabatan">
        @foreach(['Ketua', 'Wakil Ketua I', 'Wakil Ketua II', 'Wakil Ketua III', 'Sekretaris', 'Wakil Sekretaris', 'Bendahara', 'Anggota'] as $j)<option value="{{ $j }}">@endforeach
    </datalist>
@endonce
