@extends('layouts.app')

@section('title', 'Sidang & Keputusan')

@section('content')
@php
    $bolehCatat = ! empty($tingkatPilihan) && \App\Support\Akses::bolehUbah('tata_gereja');
@endphp
<div class="page-head">
    <div>
        <h2 class="page-title">Sidang & Keputusan</h2>
        <p class="page-sub">Hasil Persidangan (5 tahunan), Persidangan Luar Biasa, dan Rapat Kerja (tahunan). Hasil sidang jemaat disahkan MPK, hasil sidang klasis disahkan MPS paling lambat diajukan 1 bulan sesudah sidang; keputusan Sidang Sinode langsung berlaku (PP 1 Pasal 16–21, PP 2 Pasal 3 dan 7).</p>
    </div>
</div>

@if(! $lengkap)
    <div class="alert-warning mb-4">Pembaruan database belum dijalankan. Jalankan <code>php artisan migrate --force</code> agar jenis sidang dan alur pengesahan aktif.</div>
@endif

@foreach($pengingat as $p)
    <div class="alert-info mb-3">{{ $p }}</div>
@endforeach

{{-- Antrean pengesahan (MPK untuk jemaat, MPS untuk klasis) --}}
@if($antrean->isNotEmpty())
<div class="card mb-6 border-amber-300">
    <div class="card-body">
        <h3 class="font-semibold text-slate-900 mb-1">Menunggu pengesahan Anda ({{ $antrean->count() }})</h3>
        <p class="text-sm text-slate-600 mb-4">Periksa berkas keputusan, lalu sahkan atau kembalikan dengan catatan.</p>
        <div class="space-y-3">
            @foreach($antrean as $a)
                <div class="rounded-lg border border-slate-200 p-4" x-data="{ kembali: false }">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $a->judul_sidang }}</p>
                            <p class="text-sm text-slate-600">{{ $a->nama_jenis }} · {{ $a->jemaat->nama_jemaat ?? $a->klasis->nama_klasis ?? '' }} · {{ $a->tanggal_sidang?->translatedFormat('d F Y') }}
                                @if($a->nomor_keputusan) · No. {{ $a->nomor_keputusan }} @endif</p>
                            <p class="text-xs text-slate-500 mt-1">Diajukan {{ $a->diajukan_pada?->translatedFormat('d F Y') }}. {{ $a->keterangan_pelaksanaan }}</p>
                            @if($a->ringkasan_keputusan)<p class="text-sm text-slate-700 mt-2 whitespace-pre-line">{{ \Illuminate\Support\Str::limit($a->ringkasan_keputusan, 400) }}</p>@endif
                        </div>
                        <div class="flex flex-wrap gap-2 items-center">
                            @if($a->file_risalah)
                                <a href="{{ Storage::url($a->file_risalah) }}" target="_blank" class="btn-light btn-sm"><i data-lucide="file-text"></i> Berkas</a>
                            @endif
                            <form method="POST" action="{{ route('admin.tata-gereja.sidang.putuskan', $a) }}" onsubmit="return confirm('Sahkan hasil sidang ini?')">
                                @csrf <input type="hidden" name="aksi" value="sahkan">
                                <button class="btn-primary btn-sm"><i data-lucide="check"></i> Sahkan ({{ $a->pengesah }})</button>
                            </form>
                            <button type="button" class="btn-ghost btn-sm" @click="kembali = ! kembali">Kembalikan</button>
                        </div>
                    </div>
                    <form x-show="kembali" x-cloak method="POST" action="{{ route('admin.tata-gereja.sidang.putuskan', $a) }}" class="mt-3 flex flex-wrap gap-2 items-end">
                        @csrf <input type="hidden" name="aksi" value="kembalikan">
                        <div class="flex-1 min-w-[16rem]">
                            <label class="label">Alasan pengembalian</label>
                            <input type="text" name="catatan_pengesahan" class="input w-full" required minlength="3" maxlength="1000" placeholder="Mis. berkas keputusan belum ditandatangani pimpinan sidang">
                        </div>
                        <button class="btn-light btn-sm">Kirim pengembalian</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- Formulir pencatatan --}}
@if($bolehCatat)
<div class="card mb-6" x-data="{ tingkat: @js(old('tingkat_sidang', $tingkatPilihan[0] ?? '')), jenis: @js(old('jenis_sidang', 'Rapat Kerja')), sudah: {{ old('sudah_disahkan') ? 'true' : 'false' }} }">
    <div class="card-body">
        <h3 class="font-semibold text-slate-900 mb-4">Catat hasil sidang</h3>
        <form action="{{ route('admin.tata-gereja.sidang.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="label">Lingkup <span class="text-rose-500">*</span></label>
                    <select name="tingkat_sidang" class="input w-full" x-model="tingkat">
                        @foreach($tingkatPilihan as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Jenis sidang <span class="text-rose-500">*</span></label>
                    <select name="jenis_sidang" class="input w-full" x-model="jenis" @if($lengkap) required @endif>
                        @foreach(\App\Models\RisalahSidang::JENIS as $kode => $nama)
                            <option value="{{ $kode }}">{{ $nama }}</option>
                        @endforeach
                    </select>
                    <p x-show="tingkat === 'Jemaat' && jenis === 'Persidangan Luar Biasa'" x-cloak class="text-xs text-slate-500 mt-1">Khusus memilih Penatua dan Diaken (PP 1 Pasal 16 ayat 8).</p>
                    @error('jenis_sidang') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Tanggal sidang <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_sidang" value="{{ old('tanggal_sidang') }}" max="{{ now()->toDateString() }}" required class="input w-full">
                    @error('tanggal_sidang') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                @if($pilihWilayah)
                <div x-show="tingkat === 'Klasis'" x-cloak>
                    <label class="label">Klasis <span class="text-rose-500">*</span></label>
                    <select name="klasis_id" class="input w-full">
                        <option value="">- Pilih klasis -</option>
                        @foreach($daftarKlasis as $k)
                            <option value="{{ $k->id }}" @selected(old('klasis_id') == $k->id)>{{ $k->nama_klasis }}</option>
                        @endforeach
                    </select>
                    @error('klasis_id') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div x-show="tingkat === 'Jemaat'" x-cloak>
                    <label class="label">Jemaat <span class="text-rose-500">*</span></label>
                    <select name="jemaat_id" class="input w-full">
                        <option value="">- Pilih jemaat -</option>
                        @foreach($daftarJemaat as $j)
                            <option value="{{ $j->id }}" @selected(old('jemaat_id') == $j->id)>{{ $j->nama_jemaat }}</option>
                        @endforeach
                    </select>
                    @error('jemaat_id') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                @endif

                <div class="md:col-span-2">
                    <label class="label">Judul <span class="text-rose-500">*</span></label>
                    <input type="text" name="judul_sidang" value="{{ old('judul_sidang') }}" required maxlength="255" class="input w-full" placeholder="Contoh: Rapat Kerja Jemaat ke-12 Tahun {{ now()->year }}">
                    @error('judul_sidang') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Tempat</label>
                    <input type="text" name="tempat_sidang" value="{{ old('tempat_sidang') }}" maxlength="150" class="input w-full">
                </div>
                <div>
                    <label class="label">Nomor keputusan</label>
                    <input type="text" name="nomor_keputusan" value="{{ old('nomor_keputusan') }}" maxlength="150" class="input w-full" placeholder="Nomor ketetapan sidang">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Berkas keputusan (PDF, maks. 10 MB)</label>
                    <input type="file" name="file_risalah" accept=".pdf" class="input w-full">
                    @error('file_risalah') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-3">
                    <label class="label">Ringkasan keputusan</label>
                    <textarea name="ringkasan_keputusan" rows="3" class="input w-full">{{ old('ringkasan_keputusan') }}</textarea>
                </div>

                <div class="md:col-span-3" x-show="tingkat !== 'Sinode'">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="sudah_disahkan" value="1" x-model="sudah">
                        Arsip lama yang sudah disahkan di luar sistem
                    </label>
                    <div x-show="sudah" x-cloak class="mt-2">
                        <label class="label">Nomor dan tanggal surat pengesahan <span class="text-rose-500">*</span></label>
                        <input type="text" name="catatan_pengesahan" value="{{ old('catatan_pengesahan') }}" maxlength="1000" class="input w-full" :required="sudah">
                        @error('catatan_pengesahan') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <p x-show="! sudah" class="text-xs text-slate-500 mt-1"
                       x-text="tingkat === 'Jemaat' ? 'Setelah disimpan, hasil sidang langsung diteruskan ke MPK untuk disahkan.' : 'Setelah disimpan, hasil sidang langsung diteruskan ke MPS untuk disahkan (paling lambat 1 bulan sesudah sidang).'"></p>
                </div>
                <p class="md:col-span-3 text-xs text-slate-500" x-show="tingkat === 'Sinode'" x-cloak>Keputusan Sidang Sinode langsung berlaku.</p>

                <div class="md:col-span-3 flex justify-end">
                    <button type="submit" class="btn-primary"><i data-lucide="save"></i> Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Daftar --}}
<div class="card">
    <div class="card-body">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-2 mb-4">
            <input type="text" name="search" value="{{ request('search') }}" class="input" placeholder="Cari judul atau nomor">
            <select name="tingkat" class="input">
                <option value="">Semua lingkup</option>
                @foreach(\App\Models\RisalahSidang::TINGKAT as $t)
                    <option value="{{ $t }}" @selected(request('tingkat') === $t)>{{ $t }}</option>
                @endforeach
            </select>
            @if($lengkap)
            <select name="status" class="input">
                <option value="">Semua status</option>
                @foreach(\App\Models\RisalahSidang::STATUS as $kode => $nama)
                    <option value="{{ $kode }}" @selected(request('status') === $kode)>{{ $nama }}</option>
                @endforeach
                <option value="Arsip" @selected(request('status') === 'Arsip')>Arsip lama</option>
            </select>
            @endif
            <button class="btn-light">Saring</button>
        </form>

        <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
                <tr>
                    <th class="px-4 py-3">Sidang</th>
                    <th class="px-4 py-3">Lingkup</th>
                    <th class="px-4 py-3">Pengesahan</th>
                    <th class="px-4 py-3 text-center">Berkas</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($sidangs as $s)
                <tr class="align-top">
                    <td class="px-4 py-3">
                        <p class="font-semibold text-slate-900">{{ $s->judul_sidang }}</p>
                        <p class="text-xs text-slate-500">{{ $s->nama_jenis }} · {{ $s->tanggal_sidang?->translatedFormat('d F Y') }}@if($s->tempat_sidang) · {{ $s->tempat_sidang }}@endif
                            @if($s->nomor_keputusan)<br>No. {{ $s->nomor_keputusan }}@endif</p>
                        @if($s->ringkasan_keputusan)
                            <p class="text-xs text-slate-500 mt-1 italic">{{ \Illuminate\Support\Str::limit($s->ringkasan_keputusan, 120) }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="badge-netral">{{ $s->tingkat_sidang }}</span>
                        @if($s->tingkat_sidang !== 'Sinode')
                            <span class="block text-xs text-slate-500 mt-1">{{ $s->jemaat->nama_jemaat ?? $s->klasis->nama_klasis ?? 'Wilayah belum tercatat' }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="{{ $s->kelas_status }}">{{ $s->label_status }}{{ in_array($s->status_pengesahan, ['Diajukan', 'Disahkan', 'Dikembalikan'], true) && $s->pengesah ? ' · '.$s->pengesah : '' }}</span>
                        @if($s->diputuskan_pada && in_array($s->status_pengesahan, ['Disahkan', 'Dikembalikan'], true))
                            <span class="block text-xs text-slate-500 mt-1">{{ $s->diputuskan_pada->translatedFormat('d F Y') }}</span>
                        @endif
                        @if($s->catatan_pengesahan)
                            <span class="block text-xs {{ $s->status_pengesahan === 'Dikembalikan' ? 'text-rose-700' : 'text-slate-500' }} mt-1">{{ $s->catatan_pengesahan }}</span>
                        @endif
                        @if($s->keterangan_pelaksanaan)
                            <span class="block text-xs text-amber-700 mt-1">{{ $s->keterangan_pelaksanaan }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($s->file_risalah)
                            <a href="{{ Storage::url($s->file_risalah) }}" target="_blank" class="text-brand-700 hover:underline text-xs font-semibold">Unduh</a>
                        @else
                            <span class="text-slate-300 text-xs">–</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        @if(\App\Support\Wilayah::bolehRekaman($s->klasis_id, $s->jemaat_id))
                            <form action="{{ route('admin.tata-gereja.sidang.destroy', $s->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus catatan sidang ini beserta berkasnya?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-slate-400 hover:text-rose-600 ml-2" title="Hapus"><i data-lucide="trash-2"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
                @if(in_array($s->status_pengesahan, ['Dicatat', 'Dikembalikan'], true) && \App\Support\Wilayah::bolehRekaman($s->klasis_id, $s->jemaat_id))
                <tr>
                    <td colspan="5" class="px-4 pb-4 pt-0">
                        <details class="text-sm">
                            <summary class="cursor-pointer text-brand-700 text-xs font-semibold">{{ $s->status_pengesahan === 'Dikembalikan' ? 'Perbaiki lalu ajukan ulang' : 'Ajukan' }} ke {{ $s->pengesah }}</summary>
                            <form method="POST" action="{{ route('admin.tata-gereja.sidang.ajukan', $s) }}" enctype="multipart/form-data" class="mt-2 grid grid-cols-1 md:grid-cols-3 gap-2 items-end">
                                @csrf
                                <div><label class="label">Berkas perbaikan (PDF)</label><input type="file" name="file_risalah" accept=".pdf" class="input w-full"></div>
                                <div class="md:col-span-2"><label class="label">Ringkasan (kosongkan bila tetap)</label><input type="text" name="ringkasan_keputusan" class="input w-full"></div>
                                <div class="md:col-span-3"><button class="btn-primary btn-sm">Ajukan ke {{ $s->pengesah }}</button></div>
                            </form>
                        </details>
                    </td>
                </tr>
                @endif
                @empty
                <tr>
                    <td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada hasil sidang yang dicatat.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        @if($sidangs->hasPages())
            <div class="mt-4">{{ $sidangs->links() }}</div>
        @endif
    </div>
</div>
@endsection
