{{-- Klasifikasi, status, dan data khusus pendeta. Dipakai form create & edit. --}}
@php
    $p = $pegawai ?? null;
    $tgl = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('Y-m-d') : '';
    $pilihan = function (array $daftar, ?string $sekarang) {
        // Nilai lama di luar daftar (data migrasi) tetap ditampilkan agar tidak hilang saat disimpan.
        if ($sekarang && ! array_key_exists($sekarang, $daftar)) {
            $daftar = [$sekarang => $sekarang] + $daftar;
        }
        return $daftar;
    };
    $jenisNow = old('jenis_pegawai', $p?->jenis_pegawai);
    $statusPegNow = old('status_kepegawaian', $p?->status_kepegawaian);
    $statusNow = old('status_aktif', $p?->status_aktif ?? 'Aktif');
@endphp

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div>
        <label class="label">Jenis Pegawai <span class="text-red-600">*</span></label>
        <select id="jenis_pegawai" name="jenis_pegawai" onchange="togglePendetaFields()" class="input w-full" required>
            @unless($p)<option value="">- Klasifikasi Pegawai -</option>@endunless
            @foreach($pilihan(\App\Models\Pegawai::JENIS_PEGAWAI, $p?->jenis_pegawai) as $nilai => $label)
                <option value="{{ $nilai }}" @selected($jenisNow == $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        @error('jenis_pegawai') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label">Status Kepegawaian <span class="text-red-600">*</span></label>
        <select name="status_kepegawaian" class="input w-full" required>
            @foreach($pilihan(\App\Models\Pegawai::STATUS_KEPEGAWAIAN, $p?->status_kepegawaian) as $nilai => $label)
                <option value="{{ $nilai }}" @selected($statusPegNow == $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status_kepegawaian') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="label">Status Aktif Kedinasan <span class="text-red-600">*</span></label>
        <select name="status_aktif" class="input w-full" required>
            @foreach(\App\Models\Pegawai::STATUS_AKTIF as $nilai => $label)
                <option value="{{ $nilai }}" @selected($statusNow == $nilai)>{{ $label }}</option>
            @endforeach
        </select>
        <p class="text-xs text-slate-500 mt-1">Emeritus, Pensiun, Diberhentikan, Keluar, dan Meninggal otomatis mencabut akses login.</p>
        @error('status_aktif') <p class="field-error">{{ $message }}</p> @enderror
    </div>
</div>

<div id="field_pendeta" class="mt-6 p-4 bg-slate-50 border border-slate-200 rounded-lg hidden">
    <h5 class="text-xs font-bold text-slate-700 mb-4">Khusus Pendeta</h5>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label class="label">Tanggal Tahbisan <span class="text-red-600">*</span></label>
            <input type="date" name="tanggal_tahbisan" value="{{ old('tanggal_tahbisan', $tgl($p?->tanggal_tahbisan)) }}" class="input w-full">
            @error('tanggal_tahbisan') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Tempat Tahbisan <span class="text-red-600">*</span></label>
            <input type="text" name="tempat_tahbisan" value="{{ old('tempat_tahbisan', $p?->tempat_tahbisan) }}" placeholder="Contoh: Jemaat GPI Siloam..." class="input w-full">
            @error('tempat_tahbisan') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Nomor SK Kependetaan</label>
            <input type="text" name="nomor_sk_kependetaan" value="{{ old('nomor_sk_kependetaan', $p?->nomor_sk_kependetaan) }}" class="input w-full font-mono">
            @error('nomor_sk_kependetaan') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Pendidikan Teologi Terakhir</label>
            <input type="text" name="pendidikan_teologi_terakhir" value="{{ old('pendidikan_teologi_terakhir', $p?->pendidikan_teologi_terakhir) }}" placeholder="Cth: S.Th / M.Th" class="input w-full">
            @error('pendidikan_teologi_terakhir') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div class="md:col-span-2">
            <label class="label">Institusi Pendidikan Teologi</label>
            <input type="text" name="institusi_pendidikan_teologi" value="{{ old('institusi_pendidikan_teologi', $p?->institusi_pendidikan_teologi) }}" class="input w-full">
            @error('institusi_pendidikan_teologi') <p class="field-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
