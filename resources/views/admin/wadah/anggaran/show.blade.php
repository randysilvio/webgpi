@extends('layouts.app')
@section('title', 'Pos Anggaran Wadah')
@section('content')
@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');
    $terkunciSampai = \App\Support\Periode::sampai($kodeBuku);
    $tanggalMin = $terkunciSampai?->copy()->addDay()->toDateString();
    $penerimaan = $anggaran->jenis_anggaran === 'penerimaan';
    $persen = $anggaran->jumlah_target > 0 ? $anggaran->jumlah_realisasi / $anggaran->jumlah_target * 100 : 0;
    $bolehUbah = \App\Support\Wadah::bolehUbahRekaman($anggaran);
    $ubahId = old('edit_id');
    $unit = match ($anggaran->tingkat) {
        'jemaat' => 'Jemaat '.($anggaran->jemaat->nama_jemaat ?? '-'),
        'klasis' => 'Klasis '.($anggaran->klasis->nama_klasis ?? '-'),
        default => 'Sinode',
    };
@endphp
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <a href="{{ route('admin.wadah.anggaran.index') }}" class="text-sm text-slate-500 hover:text-brand-700 inline-flex items-center gap-1"><i data-lucide="arrow-left"></i> Anggaran wadah</a>
            <h1 class="text-xl font-semibold text-slate-900 mt-2">{{ $anggaran->nama_pos_anggaran }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $anggaran->jenisWadah->nama_wadah ?? '-' }} · {{ $unit }} · Tahun {{ $anggaran->tahun_anggaran }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <span class="{{ $penerimaan ? 'badge-sukses' : 'badge-bahaya' }}">{{ $penerimaan ? 'Pos penerimaan' : 'Pos pengeluaran' }}</span>
            <a href="{{ route('admin.wadah.laporan.index', ['jenis_wadah_id' => $anggaran->jenis_wadah_id, 'tahun' => $anggaran->tahun_anggaran, 'klasis_id' => $anggaran->klasis_id, 'jemaat_id' => $anggaran->jemaat_id, 'tingkat' => $anggaran->tingkat]) }}" class="btn-light"><i data-lucide="file-text"></i> Laporan keuangan wadah</a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="stat"><p class="stat-label">Target (RAB)</p><p class="stat-value text-xl">Rp {{ $rp($anggaran->jumlah_target) }}</p></div>
        <div class="stat"><p class="stat-label">Realisasi</p><p class="stat-value text-xl {{ $penerimaan ? 'text-emerald-700' : 'text-rose-700' }}">Rp {{ $rp($anggaran->jumlah_realisasi) }}</p></div>
        <div class="stat"><p class="stat-label">{{ $penerimaan ? 'Kurang dari target' : 'Sisa anggaran' }}</p><p class="stat-value text-xl {{ $anggaran->selisih < 0 ? 'text-amber-700' : '' }}">Rp {{ $rp($anggaran->selisih) }}</p></div>
        <div class="stat">
            <p class="stat-label">Serapan</p>
            <p class="stat-value text-xl">{{ number_format($persen, 1, ',', '.') }}%</p>
            <div class="mt-2 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full {{ $persen > 100 ? 'bg-amber-500' : 'bg-brand-600' }}" style="width: {{ min($persen, 100) }}%"></div></div>
        </div>
    </div>

    @if($anggaran->programKerja || $anggaran->keterangan)
        <div class="card card-body text-sm text-slate-600 space-y-1">
            @if($anggaran->programKerja)
                <p>Program kerja: <a href="{{ route('admin.wadah.program.edit', $anggaran->program_kerja_id) }}" class="text-brand-700 hover:underline">{{ $anggaran->programKerja->nama_program }}</a></p>
            @endif
            @if($anggaran->keterangan)<p>{{ $anggaran->keterangan }}</p>@endif
        </div>
    @endif

    @include('admin.perbendaharaan._periode', ['kodeBuku' => $kodeBuku, 'jenis' => 'wadah', 'bolehTutup' => $bolehTutup])

    @if($bolehUbah)
        <form method="POST" enctype="multipart/form-data" class="card card-body"
              x-data="{
                  id: @js($ubahId ? (int) $ubahId : null),
                  dasar: @js(url('admin/wadah/transaksi')),
                  f: { tanggal_transaksi: @js(old('tanggal_transaksi', date('Y-m-d'))), uraian: @js(old('uraian', '')), jumlah: @js(old('jumlah', '')) },
                  kosong() { this.id = null; this.f = { tanggal_transaksi: @js(date('Y-m-d')), uraian: '', jumlah: '' }; }
              }"
              :action="id ? dasar + '/' + id : @js(route('admin.wadah.transaksi.store'))"
              @ubah-transaksi.window="id = $event.detail.id; f = $event.detail.f; $el.scrollIntoView({ behavior: 'smooth', block: 'center' })">
            @csrf
            <template x-if="id"><input type="hidden" name="_method" value="PUT"></template>
            <input type="hidden" name="edit_id" :value="id">
            <input type="hidden" name="anggaran_id" value="{{ $anggaran->id }}">

            <div class="flex items-center justify-between mb-4">
                <p class="text-sm font-semibold text-slate-900" x-text="id ? 'Koreksi transaksi' : 'Catat {{ $penerimaan ? 'penerimaan' : 'pengeluaran' }}'"></p>
                <button type="button" x-show="id" x-cloak class="btn-ghost btn-sm" @click="kosong()">Batal koreksi</button>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-[10rem_1fr_12rem_14rem] gap-4 items-end">
                <div>
                    <label class="label" for="tanggal_transaksi">Tanggal</label>
                    <input id="tanggal_transaksi" type="date" name="tanggal_transaksi" x-model="f.tanggal_transaksi" required max="{{ date('Y-m-d') }}" @if($tanggalMin) min="{{ $tanggalMin }}" @endif class="input">
                </div>
                <div>
                    <label class="label" for="uraian">Uraian</label>
                    <input id="uraian" type="text" name="uraian" x-model="f.uraian" required maxlength="255" class="input" placeholder="{{ $penerimaan ? 'Mis. iuran anggota bulan Maret' : 'Mis. konsumsi ibadah padang' }}">
                </div>
                <div>
                    <label class="label" for="jumlah">Nominal (Rp)</label>
                    <input id="jumlah" type="number" name="jumlah" x-model="f.jumlah" required min="1" step="1" class="input text-right tabular-nums">
                </div>
                <div>
                    <label class="label" for="bukti_transaksi">Bukti (opsional)</label>
                    <input id="bukti_transaksi" type="file" name="bukti_transaksi" accept=".jpg,.jpeg,.png,.pdf" class="input py-1.5 text-xs">
                </div>
            </div>
            @if($errors->any())
                <div class="mt-3 text-sm text-rose-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
            @endif
            <div class="mt-4 flex justify-end">
                <button type="submit" class="btn-primary"><i data-lucide="save"></i> <span x-text="id ? 'Simpan koreksi' : 'Simpan transaksi'"></span></button>
            </div>
        </form>
    @endif

    <div class="card overflow-hidden" x-data>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-xs font-semibold text-slate-500">
                        <th class="px-5 py-3 w-28">Tanggal</th>
                        <th class="px-5 py-3">Uraian</th>
                        <th class="px-5 py-3 text-right w-40">Nominal</th>
                        <th class="px-5 py-3 text-right w-40">Kumulatif</th>
                        <th class="px-5 py-3 text-right w-28"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @php $kumulatif = 0; @endphp
                    @forelse($anggaran->transaksi as $t)
                        @php
                            $kumulatif += $t->jumlah;
                            $kunci = $terkunciSampai && $t->tanggal_transaksi->lte($terkunciSampai);
                        @endphp
                        <tr>
                            <td class="px-5 py-3 tabular-nums text-slate-700">{{ $t->tanggal_transaksi->format('d/m/Y') }}</td>
                            <td class="px-5 py-3">
                                <p class="text-slate-900">{{ $t->uraian }}</p>
                                @if($t->bukti_transaksi)
                                    <a href="{{ Storage::url($t->bukti_transaksi) }}" target="_blank" rel="noopener" class="text-xs text-brand-700 hover:underline inline-flex items-center gap-1"><i data-lucide="paperclip"></i> Bukti</a>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums font-medium">Rp {{ $rp($t->jumlah) }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-slate-500">Rp {{ $rp($kumulatif) }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @if($kunci)
                                    <span class="text-slate-400" title="Periode sudah ditutup"><i data-lucide="lock"></i></span>
                                @elseif($bolehUbah)
                                    <button type="button" class="btn-ghost btn-sm" title="Koreksi"
                                            @click="$dispatch('ubah-transaksi', { id: {{ $t->id }}, f: { tanggal_transaksi: @js($t->tanggal_transaksi->toDateString()), uraian: @js($t->uraian), jumlah: @js((int) $t->jumlah) } })">
                                        <i data-lucide="pencil"></i>
                                    </button>
                                    <form action="{{ route('admin.wadah.transaksi.destroy', $t->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus transaksi ini? Realisasi pos akan berkurang.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm text-rose-700" title="Hapus"><i data-lucide="trash-2"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada transaksi pada pos ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
