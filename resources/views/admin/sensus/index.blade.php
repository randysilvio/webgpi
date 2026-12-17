@extends('layouts.app')

@section('title', 'Sensus & Pembaruan Data')

@section('content')
<div class="space-y-6" x-data="{ tautan: @js(session('tautan')) }">
    <div class="page-head flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Sensus & Pembaruan Data</h1>
            <p class="page-sub">Kirim link ke tiap keluarga lewat WhatsApp, pindai Kartu Keluarga atau KTP, lalu verifikasi perubahan dari warga.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($bolehPindai)
                <a href="{{ route('admin.sensus.pindai', array_filter(['jemaat_id' => $jemaat?->id])) }}" class="btn-primary"><i data-lucide="scan-line"></i> Pindai KK</a>
                <a href="{{ route('admin.sensus.ktp', array_filter(['jemaat_id' => $jemaat?->id])) }}" class="btn-primary"><i data-lucide="id-card"></i> Pindai KTP</a>
            @endif
            <a href="{{ route('admin.sensus.antrean') }}" class="btn-light"><i data-lucide="inbox"></i> Antrean verifikasi
                @if($jumlahAntrean)<span class="badge-peringatan">{{ $jumlahAntrean }}</span>@endif</a>
            <a href="{{ route('admin.anggota-jemaat.formulir-kosong') }}" target="_blank" class="btn-light"><i data-lucide="printer"></i> Formulir sensus kosong</a>
        </div>
    </div>

    @unless($siap)
        <div class="alert alert-warning">Fitur ini memerlukan pembaruan database. Jalankan <code>php artisan migrate</code> di server.</div>
    @endunless

    {{-- Pilih wilayah (pengguna klasis/sinode) --}}
    @if($klasisList->isNotEmpty() || $jemaatList->isNotEmpty())
        <form method="GET" class="card card-body flex flex-wrap items-end gap-3">
            @if($klasisList->isNotEmpty())
                <div class="w-56">
                    <label class="label">Klasis</label>
                    <select name="klasis_id" class="input" onchange="this.form.jemaat_id && (this.form.jemaat_id.value=''); this.form.submit()">
                        <option value="">Semua klasis</option>
                        @foreach($klasisList as $k)<option value="{{ $k->id }}" @selected(request('klasis_id') == $k->id)>{{ $k->nama_klasis }}</option>@endforeach
                    </select>
                </div>
            @endif
            @if($jemaatList->isNotEmpty())
                <div class="w-64">
                    <label class="label">Jemaat</label>
                    <select name="jemaat_id" class="input" onchange="this.form.submit()">
                        <option value="">— pilih jemaat untuk melihat keluarga —</option>
                        @foreach($jemaatList as $j)<option value="{{ $j->id }}" @selected($jemaat?->id == $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                    </select>
                </div>
            @endif
        </form>
    @endif

    {{-- Progres --}}
    <div class="card">
        <div class="card-head flex items-center justify-between">
            <h2 class="card-title">Progres pembaruan data {{ now()->year }}{{ $jemaat ? ' · '.$jemaat->nama_jemaat : '' }}</h2>
            <span class="text-sm text-slate-600"><strong>{{ $total->sudah }}</strong> dari {{ $total->kk }} KK ({{ $total->persen }}%)</span>
        </div>
        <div class="card-body space-y-3">
            <p class="text-xs text-slate-500">{{ $judulProgres }}. KK dihitung dari kepala keluarga aktif; "sudah" = data dipastikan benar tahun ini (oleh warga lewat link, verifikasi kantor, atau pindai KK).</p>
            @forelse($progres as $p)
                <div>
                    <div class="flex justify-between text-sm"><span class="font-medium text-slate-800">{{ $p->nama }}</span><span class="text-slate-600">{{ $p->sudah }}/{{ $p->kk }} · {{ $p->persen }}%</span></div>
                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full {{ $p->persen >= 80 ? 'bg-green-600' : ($p->persen >= 40 ? 'bg-amber-500' : 'bg-brand-600') }}" style="width: {{ $p->persen }}%"></div></div>
                </div>
            @empty
                <p class="empty">Belum ada kepala keluarga aktif yang tercatat.</p>
            @endforelse
        </div>
    </div>

    {{-- Daftar keluarga --}}
    @if($keluarga)
        <div class="card">
            <div class="card-head"><h2 class="card-title">Keluarga di {{ $jemaat->nama_jemaat }}</h2></div>
            <form method="GET" class="card-body flex flex-wrap items-end gap-3 border-b border-slate-100">
                @if(request('jemaat_id'))<input type="hidden" name="jemaat_id" value="{{ request('jemaat_id') }}">@endif
                @if(request('klasis_id'))<input type="hidden" name="klasis_id" value="{{ request('klasis_id') }}">@endif
                <div class="w-44">
                    <label class="label">Sektor</label>
                    <select name="sektor" class="input" onchange="this.form.submit()">
                        <option value="">Semua sektor</option>
                        @foreach($sektorList as $s)<option value="{{ $s }}" @selected(request('sektor') === $s)>{{ $s }}</option>@endforeach
                    </select>
                </div>
                <div class="flex-1 min-w-[12rem]">
                    <label class="label">Cari kepala keluarga</label>
                    <input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="Nama">
                </div>
                <label class="inline-flex items-center gap-2 text-sm pb-2"><input type="checkbox" name="belum" value="1" @checked(request('belum')) onchange="this.form.submit()"> Hanya yang belum diperbarui</label>
                <button class="btn-light"><i data-lucide="search"></i> Cari</button>
            </form>
            <div class="table-wrap">
                <table class="table-base">
                    <thead><tr><th>Kepala keluarga</th><th>Sektor / unit</th><th>No. HP</th><th>Diperbarui</th><th>Link</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($keluarga as $k)
                        @php $t = $tautanTerakhir->get($k->id); $tahunIni = $k->terakhir_diverifikasi && \Illuminate\Support\Carbon::parse($k->terakhir_diverifikasi)->year === now()->year; @endphp
                        <tr>
                            <td><a href="{{ route('admin.anggota-jemaat.show', $k->id) }}" class="font-medium text-slate-900 hover:text-brand-700">{{ $k->nama_lengkap }}</a>
                                <p class="text-xs text-slate-500 font-mono">{{ $k->nomor_kk ?: 'No. KK belum ada' }}</p></td>
                            <td class="text-sm">{{ $k->sektor_pelayanan ?: '-' }} / {{ $k->unit_pelayanan ?: '-' }}</td>
                            <td class="text-sm">{{ $k->telepon ?: '-' }}</td>
                            <td>
                                @if($tahunIni)<span class="badge-sukses">{{ \Illuminate\Support\Carbon::parse($k->terakhir_diverifikasi)->translatedFormat('d M Y') }}</span>
                                @elseif($k->terakhir_diverifikasi)<span class="badge-netral">{{ \Illuminate\Support\Carbon::parse($k->terakhir_diverifikasi)->translatedFormat('d M Y') }}</span>
                                @else<span class="badge-peringatan">Belum</span>@endif
                            </td>
                            <td class="text-xs text-slate-600">
                                @if($t)
                                    {{ $t->dibuka_pada ? 'Dibuka '.$t->dibuka_pada->diffForHumans() : 'Dikirim '.($t->dikirim_pada ?? $t->created_at)->diffForHumans() }}
                                @else - @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if($bolehUbah && $siap)
                                    <form method="POST" action="{{ route('admin.sensus.tautan', $k->id) }}" class="inline">@csrf
                                        <button class="btn-sm btn-primary" title="Buat link pembaruan data dan kirim lewat WhatsApp"><i data-lucide="message-circle"></i> Kirim link</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.sensus.tandai', $k->id) }}" class="inline offline-ready" data-luring-label="Tandai sudah benar · {{ $k->nama_lengkap }}">@csrf
                                        <button class="btn-sm btn-light" title="Data keluarga sudah diperiksa (kunjungan rumah / kantor)"><i data-lucide="check"></i> Sudah benar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Tidak ada kepala keluarga yang cocok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-body">{{ $keluarga->links() }}</div>
        </div>
    @elseif(! $jemaat)
        <p class="text-sm text-slate-500">Pilih jemaat untuk melihat daftar keluarga dan mengirim link pembaruan data.</p>
    @endif

    {{-- Jendela kirim WhatsApp setelah link dibuat --}}
    <template x-if="tautan">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4" @keydown.escape.window="tautan = null">
            <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full p-6 space-y-4" @click.outside="tautan = null">
                <h3 class="text-lg font-semibold text-slate-900">Link untuk keluarga <span x-text="tautan.nama"></span></h3>
                <p class="text-sm text-slate-600" x-show="!tautan.adaNomor">Nomor HP keluarga ini belum tercatat. WhatsApp akan meminta Anda memilih kontak.</p>
                <textarea readonly class="input text-xs h-40" x-text="tautan.pesan"></textarea>
                <div class="flex flex-wrap gap-2 justify-end">
                    <button type="button" class="btn-light" @click="navigator.clipboard.writeText(tautan.pesan); $el.innerText = 'Tersalin ✓'"><i data-lucide="copy"></i> Salin pesan</button>
                    <a :href="tautan.wa" target="_blank" rel="noopener" class="btn-primary" @click="setTimeout(() => tautan = null, 500)"><i data-lucide="send"></i> Buka WhatsApp</a>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection
