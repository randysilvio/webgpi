@extends('layouts.app')

@section('title', 'Buku Rakersis')

@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">Buku Hasil Rakersis / Sidang Klasis</h1>
        <p class="page-sub">Unggah dokumen yang sudah disahkan per bagian; sistem menyusunnya menjadi satu buku F4 lengkap dengan daftar isi dan nomor halaman.</p>
    </div>
</div>

@if($bolehBuat)
<div class="card mb-6" x-data="{ buka: {{ $daftarBuku->total() === 0 || $errors->any() ? 'true' : 'false' }} }">
    <button type="button" @click="buka = !buka" class="w-full flex items-center justify-between px-5 py-4 text-left">
        <span class="font-semibold text-slate-800 flex items-center gap-2"><i data-lucide="book-plus" class="w-5 h-5 text-brand-700"></i> Buat buku baru</span>
        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
    </button>
    <form x-show="buka" x-cloak action="{{ route('admin.buku-sidang.store') }}" method="POST" class="card-body border-t border-slate-100 grid grid-cols-1 md:grid-cols-4 gap-4">
        @csrf
        @if($daftarKlasis->count() > 1)
            <div class="md:col-span-2">
                <label class="label">Klasis <span class="text-rose-600">*</span></label>
                <select name="klasis_id" class="input" required>
                    <option value="">- Pilih klasis -</option>
                    @foreach($daftarKlasis as $k)
                        <option value="{{ $k->id }}" @selected(old('klasis_id', $usulan['klasis_id']) == $k->id)>{{ $k->nama_klasis }}</option>
                    @endforeach
                </select>
                @error('klasis_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        @else
            <input type="hidden" name="klasis_id" value="{{ optional($daftarKlasis->first())->id }}">
        @endif
        <div>
            <label class="label">Jenis</label>
            <select name="jenis" class="input">
                @foreach(\App\Models\BukuSidang::JENIS as $kode => $nama)
                    <option value="{{ $kode }}" @selected(old('jenis', $usulan['jenis']) === $kode)>{{ $nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Ke- (angka Romawi)</label>
            <input type="text" name="ke" value="{{ old('ke', $usulan['ke']) }}" class="input" placeholder="IV">
        </div>
        <div>
            <label class="label">Tahun pelaksanaan <span class="text-rose-600">*</span></label>
            <input type="number" name="tahun" value="{{ old('tahun', $usulan['tahun']) }}" class="input" required>
            @error('tahun') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Tahun program & anggaran <span class="text-rose-600">*</span></label>
            <input type="number" name="tahun_program" value="{{ old('tahun_program', $usulan['tahun_program']) }}" class="input" required>
        </div>
        <div>
            <label class="label">Tanggal mulai</label>
            <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" class="input">
        </div>
        <div>
            <label class="label">Tanggal selesai</label>
            <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" class="input">
            @error('tanggal_selesai') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div class="md:col-span-2">
            <label class="label">Tema</label>
            <input type="text" name="tema" value="{{ old('tema') }}" class="input">
        </div>
        <div class="md:col-span-2">
            <label class="label">Subtema</label>
            <input type="text" name="subtema" value="{{ old('subtema') }}" class="input">
        </div>
        <div>
            <label class="label">Tempat</label>
            <input type="text" name="tempat" value="{{ old('tempat', $usulan['tempat']) }}" class="input">
        </div>
        <div>
            <label class="label">Ditetapkan di</label>
            <input type="text" name="ditetapkan_di" value="{{ old('ditetapkan_di', $usulan['ditetapkan_di']) }}" class="input">
        </div>
        <div>
            <label class="label">Ketua pimpinan rapat</label>
            <input type="text" name="nama_ketua" value="{{ old('nama_ketua', $usulan['nama_ketua']) }}" class="input">
        </div>
        <div>
            <label class="label">NIPG ketua</label>
            <input type="text" name="nipg_ketua" value="{{ old('nipg_ketua', $usulan['nipg_ketua']) }}" class="input">
        </div>
        <div>
            <label class="label">Sekretaris pimpinan rapat</label>
            <input type="text" name="nama_sekretaris" value="{{ old('nama_sekretaris', $usulan['nama_sekretaris']) }}" class="input">
        </div>
        <div>
            <label class="label">NIPG sekretaris</label>
            <input type="text" name="nipg_sekretaris" value="{{ old('nipg_sekretaris', $usulan['nipg_sekretaris']) }}" class="input">
        </div>
        <div class="md:col-span-4 flex items-center justify-between gap-3 pt-2 border-t border-slate-100">
            <p class="hint">Susunan bagian dibuat otomatis (disalin dari buku tahun lalu bila ada). Semua isian dapat diubah nanti.</p>
            <button type="submit" class="btn-primary"><i data-lucide="book-plus" class="w-4 h-4"></i> Buat buku</button>
        </div>
    </form>
</div>
@endif

<div class="card">
    <div class="table-wrap">
        <table class="table-base">
            <thead>
                <tr><th>Buku</th><th>Klasis</th><th>Kelengkapan</th><th>Status</th><th class="text-right">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($daftarBuku as $b)
                    <tr>
                        <td>
                            <a href="{{ route('admin.buku-sidang.show', $b) }}" class="font-semibold text-slate-800 hover:text-brand-800">{{ $b->nama_jenis }}{{ $b->ke ? ' ke-'.$b->ke : '' }} Tahun {{ $b->tahun }}</a>
                            <p class="text-xs text-slate-500">Program & anggaran {{ $b->tahun_program }}{{ $b->tempat ? ' · '.$b->tempat : '' }}</p>
                        </td>
                        <td>{{ $b->klasis->nama_klasis ?? '-' }}</td>
                        <td>
                            @php $persen = $b->bagian_count ? round($b->bagian_siap_count / $b->bagian_count * 100) : 0; @endphp
                            <div class="flex items-center gap-2">
                                <div class="w-24 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full {{ $persen === 100 ? 'bg-emerald-500' : 'bg-brand-600' }}" style="width: {{ $persen }}%"></div></div>
                                <span class="text-xs text-slate-500">{{ $b->bagian_siap_count }}/{{ $b->bagian_count }}</span>
                            </div>
                        </td>
                        <td>
                            @if($b->final)
                                <span class="badge-sukses"><i data-lucide="lock" class="w-3 h-3"></i> Ditetapkan</span>
                            @else
                                <span class="badge-peringatan">Draf</span>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            @if($b->file_buku && $b->final)
                                <a href="{{ route('admin.buku-sidang.unduh', $b) }}" target="_blank" class="btn-light btn-sm"><i data-lucide="book-open" class="w-4 h-4"></i> Baca</a>
                            @endif
                            <a href="{{ route('admin.buku-sidang.show', $b) }}" class="btn-light btn-sm">Buka</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Belum ada buku. {{ $bolehBuat ? 'Isi formulir di atas untuk memulai.' : '' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($daftarBuku->hasPages())
        <div class="px-5 py-3 border-t border-slate-100">{{ $daftarBuku->links() }}</div>
    @endif
</div>
@endsection
