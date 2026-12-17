@extends('perbarui-data.layout')

@section('title', 'Pembaruan Data Keluarga')
@section('jemaat', $tautan->jemaat->nama_jemaat ?? 'Pembaruan Data Warga')

@php
    use App\Support\KolomSensus;
    $samar = fn ($v) => $v ? substr($v, 0, 4).str_repeat('•', max(0, strlen($v) - 8)).substr($v, -4) : '';
    $kepala = \App\Support\Keluarga::kepala($keluarga);
    $nilai = fn ($a, $k) => $a->{$k} instanceof \DateTimeInterface ? $a->{$k}->format('Y-m-d') : (str_starts_with($k, 'tanggal_') && $a->{$k} ? substr((string) $a->{$k}, 0, 10) : $a->{$k});
@endphp

@section('content')
<div class="space-y-5" x-data="perbaruiData()">
    <div class="card card-body space-y-2">
        <h1 class="text-lg font-semibold text-slate-900">Syalom, keluarga {{ $kepala->nama_lengkap }}</h1>
        <p class="text-sm text-slate-600">Mohon periksa data keluarga di bawah ini. Ketuk nama untuk memperbaiki. Perubahan akan diperiksa kantor jemaat sebelum dicatat.</p>
        @if($menunggu)
            <p class="text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2">Ada {{ $menunggu }} perubahan yang sudah Anda kirim dan sedang diperiksa. Mengirim lagi akan menggantikan perubahan itu.</p>
        @endif
        <form method="POST" action="{{ route('perbarui-data.store', $tautan->token) }}">@csrf
            <button class="w-full mt-2 rounded-xl bg-green-600 hover:bg-green-700 text-white font-semibold py-3 flex items-center justify-center gap-2"><i data-lucide="circle-check"></i> Data kami sudah benar</button>
        </form>
    </div>

    <form method="POST" action="{{ route('perbarui-data.store', $tautan->token) }}" class="space-y-4">@csrf
        <h2 class="section-label">Atau perbaiki data</h2>

        {{-- Data keluarga --}}
        <div class="card card-body space-y-3">
            <p class="font-medium text-slate-900">Data rumah tangga</p>
            <div>
                <label class="label">Alamat rumah</label>
                <input type="text" name="keluarga[alamat_lengkap]" value="{{ $kepala->alamat_lengkap }}" class="input" maxlength="500">
            </div>
            <div>
                <label class="label">No. Kartu Keluarga</label>
                <input type="text" name="keluarga[nomor_kk]" inputmode="numeric" maxlength="16" class="input" placeholder="{{ $kepala->nomor_kk ? $samar($kepala->nomor_kk).' (isi hanya jika salah)' : 'Belum tercatat — isi 16 angka' }}">
            </div>
        </div>

        {{-- Anggota keluarga --}}
        @foreach($keluarga as $a)
            <div class="card" x-data="{ buka: false, laporan: '' }">
                <button type="button" @click="buka = !buka" class="w-full card-body flex items-center justify-between text-left">
                    <div>
                        <p class="font-medium text-slate-900">{{ $a->nama_lengkap }}</p>
                        <p class="text-xs text-slate-500">{{ $a->status_dalam_keluarga ?: 'Anggota keluarga' }}{{ $a->tanggal_lahir ? ' · '.\Illuminate\Support\Carbon::parse($a->tanggal_lahir)->age.' tahun' : '' }}</p>
                    </div>
                    <i data-lucide="chevron-down" class="w-5 h-5 text-slate-400 transition" :class="buka && 'rotate-180'"></i>
                </button>
                <div x-show="buka" x-cloak class="px-5 pb-5 space-y-3 border-t border-slate-100 pt-4">
                    @foreach(KolomSensus::KOLOM as $k => [$label, $jenis])
                        <div>
                            <label class="label">{{ $label }}</label>
                            @if($jenis === 'nik')
                                <input type="text" name="anggota[{{ $a->id }}][nik]" inputmode="numeric" maxlength="16" class="input"
                                       placeholder="{{ $a->nik ? $samar($a->nik).' (isi hanya jika salah)' : 'Belum tercatat — isi 16 angka' }}"
                                       @input="cekNik($event.target, '{{ $a->id }}')">
                                <p class="text-xs text-amber-700 mt-1" x-text="pesanNik['{{ $a->id }}'] || ''"></p>
                            @elseif($pilihan = KolomSensus::PILIHAN[$jenis] ?? null)
                                <select name="anggota[{{ $a->id }}][{{ $k }}]" class="input">
                                    <option value="">—</option>
                                    @foreach($pilihan as $p)<option value="{{ $p }}" @selected($a->{$k} === $p)>{{ $p }}</option>@endforeach
                                </select>
                            @elseif($jenis === 'date')
                                <input type="date" name="anggota[{{ $a->id }}][{{ $k }}]" value="{{ $nilai($a, $k) }}" max="{{ now()->toDateString() }}" class="input">
                            @else
                                <input type="text" name="anggota[{{ $a->id }}][{{ $k }}]" value="{{ $a->{$k} }}" class="input" maxlength="255">
                            @endif
                        </div>
                    @endforeach
                    <div class="rounded-lg bg-slate-50 p-3 space-y-2">
                        <label class="label">Keadaan</label>
                        <select name="anggota[{{ $a->id }}][laporan]" x-model="laporan" class="input">
                            <option value="">Masih bersama keluarga</option>
                            <option value="meninggal">Sudah meninggal dunia</option>
                            <option value="pindah">Pindah tempat tinggal / jemaat</option>
                        </select>
                        <div x-show="laporan === 'meninggal'" x-cloak>
                            <label class="label">Tanggal meninggal</label>
                            <input type="date" name="anggota[{{ $a->id }}][tanggal_meninggal]" max="{{ now()->toDateString() }}" class="input">
                        </div>
                        <div x-show="laporan !== ''" x-cloak>
                            <label class="label">Keterangan</label>
                            <input type="text" name="anggota[{{ $a->id }}][keterangan]" class="input" maxlength="500" placeholder="mis. pindah ke Jemaat … di Sorong">
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        {{-- Anggota baru (bayi, menantu, dll.) --}}
        <template x-for="(b, i) in baru" :key="i">
            <div class="card card-body space-y-3">
                <div class="flex items-center justify-between">
                    <p class="font-medium text-slate-900">Anggota keluarga baru</p>
                    <button type="button" @click="baru.splice(i, 1)" class="text-xs text-red-600">Hapus</button>
                </div>
                <div><label class="label">Nama lengkap</label><input type="text" :name="`baru[${i}][nama_lengkap]`" class="input" maxlength="255" required></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">Jenis kelamin</label>
                        <select :name="`baru[${i}][jenis_kelamin]`" class="input"><option value="">—</option>@foreach(KolomSensus::PILIHAN['jk'] as $p)<option>{{ $p }}</option>@endforeach</select></div>
                    <div><label class="label">Hubungan</label>
                        <select :name="`baru[${i}][status_dalam_keluarga]`" class="input">@foreach(KolomSensus::PILIHAN['hubungan'] as $p)<option @selected($p === 'Anak')>{{ $p }}</option>@endforeach</select></div>
                    <div><label class="label">Tempat lahir</label><input type="text" :name="`baru[${i}][tempat_lahir]`" class="input"></div>
                    <div><label class="label">Tanggal lahir</label><input type="date" :name="`baru[${i}][tanggal_lahir]`" max="{{ now()->toDateString() }}" class="input"></div>
                </div>
                <div><label class="label">NIK (jika sudah ada)</label><input type="text" :name="`baru[${i}][nik]`" inputmode="numeric" maxlength="16" class="input"></div>
            </div>
        </template>
        <button type="button" @click="baru.push({})" class="w-full rounded-xl border-2 border-dashed border-slate-300 py-3 text-sm font-medium text-slate-600 hover:bg-white"><i data-lucide="user-plus" class="w-4 h-4 inline"></i> Tambah anggota keluarga (bayi, menantu, dll.)</button>

        <div class="card card-body">
            <label class="label">Catatan untuk kantor jemaat (opsional)</label>
            <textarea name="catatan" rows="3" class="input" maxlength="1000"></textarea>
        </div>

        <button class="w-full rounded-xl bg-brand-700 hover:bg-brand-800 text-white font-semibold py-3 flex items-center justify-center gap-2"><i data-lucide="send"></i> Kirim perubahan</button>
    </form>
</div>

<script>
    function perbaruiData() {
        return {
            baru: [],
            pesanNik: {},
            // Pemeriksaan sederhana: 16 angka dan tanggal (digit 7-12) masuk akal.
            cekNik(el, id) {
                const v = el.value.replace(/\D/g, '');
                el.value = v;
                let pesan = '';
                if (v.length > 0 && v.length !== 16) pesan = 'NIK harus 16 angka (sekarang ' + v.length + ').';
                else if (v.length === 16) {
                    let hari = parseInt(v.substr(6, 2), 10), bulan = parseInt(v.substr(8, 2), 10);
                    if (hari > 40) hari -= 40;
                    if (hari < 1 || hari > 31 || bulan < 1 || bulan > 12) pesan = 'Susunan NIK tampaknya salah, mohon periksa kembali.';
                }
                this.pesanNik[id] = pesan;
            },
        };
    }
</script>
@endsection
