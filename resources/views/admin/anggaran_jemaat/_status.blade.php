@php
    $adaPos = $apbKartu->exists && $apbKartu->pos->isNotEmpty();
    $jumlahP = $adaPos ? $apbKartu->pos->where('jenis', 'Pendapatan')->sum('jumlah') : 0;
    $jumlahB = $adaPos ? $apbKartu->pos->where('jenis', 'Belanja')->sum('jumlah') : 0;
    $bisaAjukan = $bendahara && $adaPos && in_array($apbKartu->status, ['Rancangan', 'Dikembalikan'], true);
    $akhirRiwayat = collect($apbKartu->riwayat ?? [])->last();
@endphp
<div class="card card-body" x-data="{ ajukan: false, balik: false }">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-slate-900">{{ $judul }}</p>
            <p class="text-xs text-slate-500 mt-0.5">{{ $keterangan }}</p>
        </div>
        @if($apbKartu->exists)
            <span class="{{ $apbKartu->kelas }} shrink-0">{{ $apbKartu->label }}</span>
        @else
            <span class="badge-netral shrink-0">Belum disusun</span>
        @endif
    </div>

    @if($adaPos)
        <dl class="grid grid-cols-2 gap-2 mt-4 text-sm tabular-nums">
            <div><dt class="text-xs text-slate-500">Pendapatan</dt><dd class="font-semibold">Rp {{ number_format($jumlahP, 0, ',', '.') }}</dd></div>
            <div><dt class="text-xs text-slate-500">Belanja</dt><dd class="font-semibold">Rp {{ number_format($jumlahB, 0, ',', '.') }}</dd></div>
        </dl>
        @if(abs($jumlahP - $jumlahB) >= 1)
            <p class="text-xs mt-2 {{ $jumlahB > $jumlahP ? 'text-rose-700' : 'text-slate-500' }}">
                {{ $jumlahB > $jumlahP ? 'Defisit' : 'Surplus' }} Rp {{ number_format(abs($jumlahP - $jumlahB), 0, ',', '.') }}{{ $jumlahB > $jumlahP ? ' — jelaskan sumber penutupnya (mis. sisa kas tahun lalu).' : '' }}
            </p>
        @endif
    @endif

    @if($apbKartu->raker_nomor)
        <p class="text-xs text-slate-600 mt-3"><i data-lucide="gavel" class="inline w-3.5 h-3.5"></i> Keputusan Rapat Kerja Jemaat {{ $apbKartu->raker_nomor }}{{ $apbKartu->raker_tanggal ? ', '.$apbKartu->raker_tanggal->translatedFormat('d F Y') : '' }}</p>
    @endif
    @if($apbKartu->status === 'Disahkan' && $apbKartu->diputuskan_pada)
        <p class="text-xs text-emerald-700 mt-1">Disahkan MPK {{ $apbKartu->diputuskan_pada->translatedFormat('d F Y') }}.</p>
    @endif
    @if($apbKartu->catatan && in_array($apbKartu->status, ['Dikembalikan', 'Rancangan'], true))
        <p class="text-xs text-rose-700 mt-1">{{ $apbKartu->status === 'Dikembalikan' ? 'Catatan MPK' : 'Alasan perubahan' }}: {{ $apbKartu->catatan }}</p>
    @endif
    @if($apbKartu->status === 'Diajukan' && ! $apbKartu->bolehDilaksanakan())
        <p class="text-xs text-slate-500 mt-1">Bila sampai akhir Februari {{ $apbKartu->tahun }} belum diputuskan MPK, APBJ yang sudah ditetapkan Raker dapat dilaksanakan (PP No. 5 Pasal 2 ayat 7).</p>
    @endif
    @if($akhirRiwayat)
        <p class="text-[11px] text-slate-400 mt-2">Terakhir: {{ $akhirRiwayat['aksi'] }} · {{ $akhirRiwayat['oleh'] ?? '-' }} · {{ \Carbon\Carbon::parse($akhirRiwayat['pada'])->translatedFormat('d M Y H:i') }}</p>
    @endif

    <div class="flex flex-wrap gap-2 mt-4">
        @if($bendahara && $tersedia)
            <a href="{{ route('admin.anggaran-jemaat.susun', ['tahun' => $apbKartu->tahun]) }}" class="btn-primary btn-sm">
                <i data-lucide="pencil"></i> {{ $adaPos ? ($apbKartu->status === 'Disahkan' ? 'Perubahan anggaran' : 'Ubah rancangan') : 'Susun rancangan' }}
            </a>
        @endif
        @if($bisaAjukan)
            <button type="button" class="btn-light btn-sm" @click="ajukan = !ajukan"><i data-lucide="send"></i> Catat keputusan Raker &amp; ajukan ke MPK</button>
        @endif
        @if($bolehSahkan && $apbKartu->status === 'Diajukan')
            <form method="POST" action="{{ route('admin.anggaran-jemaat.putuskan', $apbKartu) }}" onsubmit="return confirm('Sahkan APBJ {{ $apbKartu->tahun }}?')">
                @csrf <input type="hidden" name="aksi" value="sahkan">
                <button class="btn-primary btn-sm"><i data-lucide="badge-check"></i> Sahkan (MPK)</button>
            </form>
            <button type="button" class="btn-ghost btn-sm" @click="balik = !balik">Kembalikan</button>
        @endif
    </div>

    @if($bisaAjukan)
        <form x-show="ajukan" x-cloak method="POST" action="{{ route('admin.anggaran-jemaat.ajukan') }}" class="grid gap-3 sm:grid-cols-[1fr_10rem_auto] sm:items-end mt-4 pt-4 border-t border-slate-100">
            @csrf <input type="hidden" name="tahun" value="{{ $apbKartu->tahun }}">
            <div><label class="label">Nomor keputusan Rapat Kerja Jemaat</label><input type="text" name="raker_nomor" value="{{ old('raker_nomor', $apbKartu->raker_nomor) }}" required minlength="3" maxlength="150" class="input" placeholder="Mis. 03/KEP/RAKER-JMT/XI/{{ now()->year }}"></div>
            <div><label class="label">Tanggal Raker</label><input type="date" name="raker_tanggal" value="{{ old('raker_tanggal', $apbKartu->raker_tanggal?->toDateString()) }}" max="{{ date('Y-m-d') }}" required class="input"></div>
            <button class="btn-primary"><i data-lucide="send"></i> Ajukan</button>
        </form>
    @endif
    @if($bolehSahkan && $apbKartu->status === 'Diajukan')
        <form x-show="balik" x-cloak method="POST" action="{{ route('admin.anggaran-jemaat.putuskan', $apbKartu) }}" class="flex gap-2 mt-3">
            @csrf <input type="hidden" name="aksi" value="kembalikan">
            <input type="text" name="catatan" required maxlength="1000" class="input" placeholder="Catatan perbaikan untuk Majelis Jemaat">
            <button class="btn-light btn-sm">Kirim</button>
        </form>
    @endif
</div>
