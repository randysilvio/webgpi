@extends('layouts.app')
@section('title', 'Buku Kas Jemaat')
@section('content')
@php($rp = fn ($n) => number_format($n, 0, ',', '.'))
@php($terkunciSampai = $kodeBuku ? \App\Support\Periode::sampai($kodeBuku) : null)
@php($tanggalMin = $terkunciSampai?->copy()->addDay()->toDateString())
@php($masuk = $transaksiBulanIni->where('jenis_transaksi', 'Pemasukan')->sum('nominal'))
@php($keluar = $transaksiBulanIni->where('jenis_transaksi', 'Pengeluaran')->sum('nominal'))
<div class="space-y-6">

    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Buku Kas Jemaat</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $kategori }} · {{ \Carbon\Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y') }}</p>
        </div>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            @if($jemaatList->isNotEmpty())
                <div class="w-full sm:w-56">
                    <label class="label">Jemaat</label>
                    <select name="jemaat_id" class="input" onchange="this.form.submit()">
                        <option value="">Pilih jemaat</option>
                        @foreach($jemaatList as $j)<option value="{{ $j->id }}" @selected($jemaatId == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                    </select>
                </div>
            @endif
            <div class="w-36">
                <label class="label">Bulan</label>
                <select name="bulan" class="input" onchange="this.form.submit()">
                    @foreach(range(1, 12) as $m)<option value="{{ $m }}" @selected($bulan == $m)>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>@endforeach
                </select>
            </div>
            <div class="w-24">
                <label class="label">Tahun</label>
                <input type="number" name="tahun" value="{{ $tahun }}" min="2000" max="2100" class="input" onchange="this.form.submit()">
            </div>
            <input type="hidden" name="kategori_kas" value="{{ $kategori }}">
            <button type="submit" name="print" value="1" formtarget="_blank" class="btn-light" @disabled(! $jemaatId)><i data-lucide="printer"></i> Cetak laporan</button>
            <a href="{{ route('admin.anggaran-jemaat.index', array_filter(['tahun' => $tahun, 'jemaat_id' => $jemaatList->isNotEmpty() ? $jemaatId : null])) }}" class="btn-light"><i data-lucide="calculator"></i> APB Jemaat</a>
        </form>
    </div>

    @unless($jemaatId)
        <div class="card card-body text-sm text-slate-500">Pilih jemaat untuk melihat buku kasnya.</div>
    @else
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="stat"><p class="stat-label">Saldo awal</p><p class="stat-value text-xl">Rp {{ $rp($saldoAwal) }}</p></div>
            <div class="stat"><p class="stat-label">Penerimaan</p><p class="stat-value text-xl text-emerald-700">Rp {{ $rp($masuk) }}</p></div>
            <div class="stat"><p class="stat-label">Pengeluaran</p><p class="stat-value text-xl text-rose-700">Rp {{ $rp($keluar) }}</p></div>
            <div class="stat"><p class="stat-label">Saldo akhir</p><p class="stat-value text-xl {{ $saldoAkhir < 0 ? 'text-rose-700' : '' }}">Rp {{ $rp($saldoAkhir) }}</p></div>
        </div>

        @include('admin.perbendaharaan._periode', ['kodeBuku' => $kodeBuku, 'jenis' => 'jemaat', 'bolehTutup' => $bendahara])

        @if($bendahara)
            @php($ubahId = old('edit_id'))
            <form method="POST" class="card card-body"
                  x-data="{
                      id: @js($ubahId ? (int) $ubahId : null),
                      kode: @js($pilihanKode),
                      kodeCocok() { return this.kode.filter(k => k.jenis === this.f.jenis_transaksi); },
                      kodeLuar() { return this.f.kode_ayat && ! this.kodeCocok().some(k => k.kode === this.f.kode_ayat); },
                      dasar: @js(url('admin/keuangan-jemaat')),
                      f: {
                          tanggal: @js(old('tanggal', date('Y-m-d'))), uraian: @js(old('uraian', '')), kode_ayat: @js(old('kode_ayat', '')),
                          jenis_transaksi: @js(old('jenis_transaksi', 'Pemasukan')), nominal: @js(old('nominal', ''))
                      },
                      ubah(t) { this.id = t.id; this.f = { ...t }; delete this.f.id; this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' }); },
                      batal() { this.id = null; this.f = { tanggal: @js(date('Y-m-d')), uraian: '', kode_ayat: '', jenis_transaksi: 'Pemasukan', nominal: '' }; }
                  }"
                  :action="id ? dasar + '/' + id : @js(route('admin.keuangan-jemaat.store'))"
                  @ubah-kas.window="ubah($event.detail)">
                @csrf
                <input type="hidden" name="_method" value="PUT" :disabled="!id">
                <input type="hidden" name="edit_id" :value="id ?? ''">
                <input type="hidden" name="kategori_kas" value="{{ $kategori }}">
                <p class="text-sm font-semibold text-slate-900 mb-4" x-text="id ? 'Koreksi transaksi' : 'Catat transaksi'">Catat transaksi</p>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[10rem_1fr_13rem_9rem_11rem_auto] lg:items-end">
                    <div><label class="label">Tanggal</label><input type="date" name="tanggal" x-model="f.tanggal" max="{{ date('Y-m-d') }}" @if($tanggalMin) min="{{ $tanggalMin }}" @endif required class="input"></div>
                    <div><label class="label">Uraian</label><input type="text" name="uraian" x-model="f.uraian" required maxlength="255" class="input" placeholder="Mis. Persembahan ibadah Minggu"></div>
                    @if($pilihanKode->isNotEmpty())
                        <div><label class="label">Ayat / pasal APBJ</label>
                            <select name="kode_ayat" x-model="f.kode_ayat" class="input">
                                <option value="">— tanpa kode —</option>
                                <template x-for="k in kodeCocok()" :key="k.kode"><option :value="k.kode" x-text="k.kode + ' ' + k.uraian" :selected="k.kode === f.kode_ayat"></option></template>
                                <template x-if="kodeLuar()"><option :value="f.kode_ayat" x-text="f.kode_ayat + ' (di luar APBJ)'" selected></option></template>
                            </select>
                        </div>
                    @else
                        <div><label class="label">Kode ayat</label><input type="text" name="kode_ayat" x-model="f.kode_ayat" maxlength="50" class="input" title="Susun APB Jemaat supaya kode ayat/pasal bisa dipilih"></div>
                    @endif
                    <div><label class="label">Jenis</label>
                        <select name="jenis_transaksi" x-model="f.jenis_transaksi" class="input"><option value="Pemasukan">Penerimaan</option><option value="Pengeluaran">Pengeluaran</option></select>
                    </div>
                    <div><label class="label">Nominal (Rp)</label><input type="number" name="nominal" x-model="f.nominal" min="1" required class="input"></div>
                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary"><i data-lucide="save"></i> <span x-text="id ? 'Simpan koreksi' : 'Simpan'">Simpan</span></button>
                        <button type="button" class="btn-ghost" x-show="id" x-cloak @click="batal()">Batal</button>
                    </div>
                </div>
                @if($terkunciSampai)
                    <p class="mt-3 text-xs text-slate-500">Tanggal transaksi harus setelah {{ $terkunciSampai->translatedFormat('d F Y') }} (periode sebelumnya sudah ditutup).</p>
                @endif
            </form>
        @endif

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-3 w-12 text-center">No</th>
                            <th class="px-4 py-3 w-28">Tanggal</th>
                            <th class="px-4 py-3">Uraian</th>
                            <th class="px-4 py-3 w-24 text-center">Kode ayat</th>
                            <th class="px-4 py-3 w-36 text-right">Penerimaan</th>
                            <th class="px-4 py-3 w-36 text-right">Pengeluaran</th>
                            <th class="px-4 py-3 w-36 text-right">Saldo</th>
                            @if($bendahara)<th class="px-4 py-3 w-24 text-center">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        <tr class="bg-slate-50/60">
                            <td colspan="6" class="px-4 py-3 text-right text-xs font-medium text-slate-600">Saldo bulan sebelumnya</td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ $rp($saldoAwal) }}</td>
                            @if($bendahara)<td></td>@endif
                        </tr>
                        @forelse($transaksiBulanIni as $index => $trx)
                            @php($kunci = $terkunciSampai && $trx->tanggal->lte($terkunciSampai))
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 text-center text-xs text-slate-400">{{ $index + 1 }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $trx->tanggal->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-slate-900">{{ $trx->uraian }}</td>
                                <td class="px-4 py-3 text-center text-slate-500">{{ $trx->kode_ayat ?: '-' }}</td>
                                <td class="px-4 py-3 text-right text-emerald-700">{{ $trx->jenis_transaksi == 'Pemasukan' ? $rp($trx->nominal) : '' }}</td>
                                <td class="px-4 py-3 text-right text-rose-700">{{ $trx->jenis_transaksi == 'Pengeluaran' ? $rp($trx->nominal) : '' }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ $rp($trx->saldo_berjalan) }}</td>
                                @if($bendahara)
                                    <td class="px-4 py-3">
                                        @if($kunci)
                                            <span class="flex justify-center text-slate-400" title="Periode sudah ditutup"><i data-lucide="lock"></i></span>
                                        @else
                                            <div class="flex justify-center gap-1">
                                                <button type="button" class="btn-ghost btn-sm" title="Koreksi"
                                                        @click="$dispatch('ubah-kas', @js(['id' => $trx->id, 'tanggal' => $trx->tanggal->toDateString(), 'uraian' => $trx->uraian, 'kode_ayat' => $trx->kode_ayat ?? '', 'jenis_transaksi' => $trx->jenis_transaksi, 'nominal' => (float) $trx->nominal]))">
                                                    <i data-lucide="pencil"></i>
                                                </button>
                                                <form action="{{ route('admin.keuangan-jemaat.destroy', $trx->id) }}" method="POST" onsubmit="return confirm('Hapus transaksi ini? Saldo akan dihitung ulang.')">
                                                    @csrf @method('DELETE')
                                                    <button class="btn-ghost btn-sm text-rose-600" title="Hapus"><i data-lucide="trash-2"></i></button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bendahara ? 8 : 7 }}" class="px-4 py-10 text-center text-slate-400">Belum ada transaksi pada bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endunless
</div>
@endsection
