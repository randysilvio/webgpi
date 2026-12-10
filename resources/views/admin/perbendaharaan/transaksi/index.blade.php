@extends('layouts.app')

@section('title', 'Buku Kas Umum')

@section('content')
    <x-admin-index 
        title="Buku Kas Umum · {{ \App\Support\BukuKas::nama($buku) }}" 
        subtitle="Pencatatan harian penerimaan dan pengeluaran kas tahun {{ $tahun }}."
        create-route="{{ $bisaMencatat ? route('admin.perbendaharaan.transaksi.create') : '' }}"
        create-label="Catat Kas Baru"
        :pagination="$transaksis"
    >
        <x-slot name="stats">
            @php($rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'))
            <div class="stat"><p class="stat-label">Saldo awal</p><p class="stat-value text-xl">{{ $rp($ringkasan['saldo_awal']) }}</p></div>
            <div class="stat"><p class="stat-label">Penerimaan {{ $ringkasan['label'] }}</p><p class="stat-value text-xl text-emerald-700">{{ $rp($ringkasan['masuk']) }}</p></div>
            <div class="stat"><p class="stat-label">Pengeluaran {{ $ringkasan['label'] }}</p><p class="stat-value text-xl text-rose-700">{{ $rp($ringkasan['keluar']) }}</p></div>
            <div class="stat"><p class="stat-label">Saldo akhir</p><p class="stat-value text-xl {{ $ringkasan['saldo_akhir'] < 0 ? 'text-rose-700' : '' }}">{{ $rp($ringkasan['saldo_akhir']) }}</p></div>
        </x-slot>

        <x-slot name="sisipan">
            @include('admin.perbendaharaan._periode', ['kodeBuku' => $kodeBuku, 'jenis' => 'induk', 'bolehTutup' => $bisaMencatat])
        </x-slot>

        {{-- SLOT FILTERS --}}
        <x-slot name="filters">
            <form action="{{ route('admin.perbendaharaan.transaksi.index') }}" method="GET" class="flex flex-wrap gap-3 items-end">
                @if($pilihanBuku = \App\Support\BukuKas::pilihan())
                    <div class="w-full sm:w-56">
                        <label class="label">Buku kas</label>
                        <select name="klasis_id" onchange="this.form.submit()" class="input">
                            @foreach($pilihanBuku as $id => $nama)
                                <option value="{{ $id }}" @selected((string) request('klasis_id') === (string) $id)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="w-28">
                    <label class="label">Tahun</label>
                    <select name="tahun" onchange="this.form.submit()" class="input">
                        @for($t = now()->year + 1; $t >= now()->year - 5; $t--)
                            <option value="{{ $t }}" @selected($tahun == $t)>{{ $t }}</option>
                        @endfor
                    </select>
                </div>
                <div class="w-40">
                    <label class="label">Bulan</label>
                    <select name="bulan" onchange="this.form.submit()" class="input">
                        <option value="">Semua bulan</option>
                        @for($i = 1; $i <= 12; $i++)
                            <option value="{{ $i }}" @selected(request('bulan') == $i)>{{ \Carbon\Carbon::create(null, $i, 1)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                </div>
                <div class="flex-1 min-w-[12rem]">
                    <label class="label">Cari</label>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Uraian atau nomor bukti" class="input">
                </div>
                <button type="submit" class="btn-light"><i data-lucide="search"></i> Terapkan</button>
            </form>
            @unless($bisaMencatat)
                <p class="mt-3 text-xs text-slate-500"><i data-lucide="eye"></i> Mode baca: transaksi hanya dapat dicatat oleh kantor pemilik buku ini.</p>
            @endunless
        </x-slot>

        {{-- SLOT TABLE HEAD --}}
        <x-slot name="tableHead">
            <th class="px-6 py-4 w-32">Tanggal</th>
            <th class="px-6 py-4">Kode & Uraian</th>
            <th class="px-6 py-4 text-right">Penerimaan (Rp)</th>
            <th class="px-6 py-4 text-right">Pengeluaran (Rp)</th>
            <th class="px-6 py-4 text-center">Bukti & Aksi</th>
        </x-slot>

        {{-- LOOP DATA --}}
        @forelse($transaksis as $trx)
            <tr class="hover:bg-slate-50 transition group">
                <x-td>
                    <div class="font-bold text-slate-700 text-sm">{{ $trx->tanggal_transaksi->format('d/m/Y') }}</div>
                </x-td>
                <x-td>
                    <div class="flex items-start gap-3">
                        <span class="font-mono font-bold text-xs bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded-lg border border-slate-200 mt-0.5">
                            {{ $trx->mataAnggaran->kode ?? '-' }}
                        </span>
                        <div>
                            <div class="font-bold text-slate-800 text-sm">{{ $trx->keterangan }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                Akun: {{ $trx->mataAnggaran->nama_mata_anggaran ?? '-' }}
                                @if($trx->nomor_bukti)
                                    <span class="mx-1 text-slate-300">|</span> No. Bukti: <span class="font-mono text-slate-600">{{ $trx->nomor_bukti }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </x-td>
                <x-td class="text-right">
                    @if(optional($trx->mataAnggaran)->jenis == 'Pendapatan')
                        <span class="font-mono font-bold text-emerald-600 bg-emerald-50 px-2 py-1 rounded-lg">
                            {{ number_format($trx->nominal, 0, ',', '.') }}
                        </span>
                    @else
                        <span class="text-slate-300">-</span>
                    @endif
                </x-td>
                <x-td class="text-right">
                    @if(optional($trx->mataAnggaran)->jenis == 'Belanja')
                        <span class="font-mono font-bold text-red-600 bg-red-50 px-2 py-1 rounded-lg">
                            {{ number_format($trx->nominal, 0, ',', '.') }}
                        </span>
                    @else
                        <span class="text-slate-300">-</span>
                    @endif
                </x-td>
                <x-td class="text-center">
                    <div class="flex justify-center gap-2">
                        @if($trx->file_bukti_path)
                            <a href="{{ Storage::url($trx->file_bukti_path) }}" target="_blank" class="text-brand-600 hover:text-brand-800 p-1" title="Lihat Bukti Lampiran">
                                <i data-lucide="receipt"></i>
                            </a>
                        @endif
                        
                        @if($bisaMencatat && $terkunciSampai && $trx->tanggal_transaksi->lte($terkunciSampai))
                            <span class="text-slate-400 p-1" title="Periode sudah ditutup"><i data-lucide="lock"></i></span>
                        @elseif($bisaMencatat)
                        <a href="{{ route('admin.perbendaharaan.transaksi.edit', $trx->id) }}" class="text-slate-400 hover:text-brand-700 p-1" title="Ubah">
                            <i data-lucide="pencil"></i>
                        </a>
                        <form action="{{ route('admin.perbendaharaan.transaksi.destroy', $trx->id) }}" method="POST" class="inline" onsubmit="return confirm('Batalkan transaksi ini? Saldo akan disesuaikan kembali.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-slate-400 hover:text-red-600 p-1 transition" title="Batalkan Transaksi">
                                <i data-lucide="trash-2"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </x-td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-6 py-12 text-center text-slate-400 italic">
                    Belum ada transaksi pada periode ini.
                </td>
            </tr>
        @endforelse

    </x-admin-index>
@endsection