{{--
    Panel tutup buku. Variabel:
      $kodeBuku   kode buku (lihat App\Support\Periode)
      $jenis      'induk', 'jemaat', atau 'wadah' (untuk formulir tutup)
      $bolehTutup apakah pengguna pemilik buku ini
--}}
@php
    $sampai = \App\Support\Periode::sampai($kodeBuku);
    $bisaDitutup = $bolehTutup ? \App\Support\Periode::bulanBisaDitutup($kodeBuku) : [];
    $bolehBuka = \App\Support\Periode::bolehMembuka() && $sampai;
    $riwayat = \App\Support\Periode::riwayat($kodeBuku);
@endphp
<div class="card card-body" x-data="{ buka: false }">
    <div class="flex flex-col lg:flex-row lg:items-center gap-4">
        <div class="flex items-start gap-3 flex-1 min-w-0">
            <span class="grid place-items-center h-10 w-10 shrink-0 rounded-full {{ $sampai ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-500' }}">
                <i data-lucide="{{ $sampai ? 'lock' : 'lock-open' }}"></i>
            </span>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-900">
                    @if($sampai)
                        Buku ditutup sampai {{ $sampai->translatedFormat('d F Y') }}
                    @else
                        Belum ada periode yang ditutup
                    @endif
                </p>
                <p class="text-xs text-slate-500 mt-0.5">
                    @if($sampai)
                        Transaksi sampai tanggal itu terkunci dan tidak dapat diubah.
                    @else
                        Tutup buku setiap akhir bulan setelah kas dicocokkan, agar laporan yang sudah diserahkan tidak berubah.
                    @endif
                    @if($riwayat->isNotEmpty())
                        <button type="button" class="text-brand-700 hover:underline" @click="$refs.riwayat.showModal()">Riwayat</button>
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($bisaDitutup)
                <form action="{{ route('admin.perbendaharaan.tutup-buku.tutup') }}" method="POST" class="flex items-center gap-2"
                      onsubmit="return confirm('Tutup buku sampai akhir bulan yang dipilih? Transaksi periode itu tidak dapat diubah lagi.')">
                    @csrf
                    <input type="hidden" name="jenis" value="{{ $jenis }}">
                    @if($jenis === 'wadah')<input type="hidden" name="buku" value="{{ $kodeBuku }}">@endif
                    <select name="bulan" class="input !w-auto" aria-label="Tutup sampai bulan">
                        @foreach($bisaDitutup as $nilai => $nama)
                            <option value="{{ $nilai }}">{{ $nama }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn-primary"><i data-lucide="lock"></i> Tutup buku</button>
                </form>
            @endif
            @if($bolehBuka)
                <button type="button" class="btn-light" @click="buka = !buka"><i data-lucide="lock-open"></i> Buka kembali</button>
            @endif
        </div>
    </div>

    @if($bolehBuka)
        <form x-show="buka" x-cloak action="{{ route('admin.perbendaharaan.tutup-buku.buka') }}" method="POST"
              class="mt-4 pt-4 border-t border-slate-100 grid gap-3 sm:grid-cols-[12rem_1fr_auto] sm:items-end">
            @csrf
            <input type="hidden" name="buku" value="{{ $kodeBuku }}">
            <div>
                <label class="label">Buka mulai bulan</label>
                <select name="bulan" class="input">
                    @foreach(\App\Support\Periode::bulanBisaDibuka($kodeBuku) as $nilai => $nama)
                        <option value="{{ $nilai }}">{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Alasan koreksi</label>
                <input type="text" name="alasan" required minlength="5" maxlength="255" class="input" placeholder="Mis. salah input nominal persembahan minggu ke-3">
            </div>
            <button type="submit" class="btn-light">Buka periode</button>
        </form>
    @endif

    @if($riwayat->isNotEmpty())
        <dialog x-ref="riwayat" class="rounded-2xl p-0 w-full max-w-lg backdrop:bg-slate-900/40">
            <div class="p-6">
                <div class="flex items-center justify-between">
                    <p class="font-semibold text-slate-900">Riwayat tutup buku</p>
                    <button type="button" class="btn-ghost btn-sm" @click="$refs.riwayat.close()" aria-label="Tutup"><i data-lucide="x"></i></button>
                </div>
                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                    @foreach($riwayat as $r)
                        <li class="py-3">
                            <p class="text-slate-900">
                                <span class="{{ $r->aksi === 'tutup' ? 'badge-brand' : 'badge-emas' }}">{{ $r->aksi === 'tutup' ? 'Ditutup' : 'Dibuka' }}</span>
                                sampai {{ $r->sampai_tanggal?->translatedFormat('d F Y') ?? '-' }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">{{ $r->user->name ?? 'Sistem' }} · {{ $r->created_at->translatedFormat('d M Y H:i') }}@if($r->catatan) · {{ $r->catatan }}@endif</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </dialog>
    @endif
</div>
