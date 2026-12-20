@extends('layouts.app')

@section('title', $buku->nama_jenis.' '.$buku->tahun)

@php
    $siap = $buku->bagian->filter->siap->count();
    $jumlah = $buku->bagian->count();
    $cfg = [
        'bagian' => $buku->bagian->map(fn ($b) => [
            'id' => $b->id, 'judul' => $b->judul, 'kelompok' => $b->kelompok, 'sub' => (bool) $b->sub,
            'daftar_isi' => (bool) $b->daftar_isi, 'jumlah_halaman' => $b->jumlah_halaman,
            'berkas' => $b->file_pdf ? route('admin.buku-sidang.bagian.berkas', $b) : null,
        ])->values(),
        'simpanUrl' => route('admin.buku-sidang.simpan', $buku),
        'judulBuku' => 'Buku Hasil '.$buku->judul,
        'kunci' => 'bukuSidang.'.$buku->id,
        'sudahDisusun' => (bool) ($buku->disusun_pada && $buku->file_buku),
        'bolehUbah' => $bolehUbah,
        'maksByte' => 50 * 1024 * 1024,
    ];
    $templat = app(\App\Support\BukuSidangTemplat::class);
    $lengkapKeterangan = $buku->tanggal_mulai && $buku->nama_ketua && $buku->nama_sekretaris && $buku->tema;
@endphp

@section('content')
<div x-data="penyusunBuku(@js($cfg))">

    {{-- Kepala --}}
    <div class="page-head">
        <div>
            <a href="{{ route('admin.buku-sidang.index') }}" class="text-xs text-slate-500 hover:text-brand-800 inline-flex items-center gap-1"><i data-lucide="arrow-left" class="w-3 h-3"></i> Semua buku</a>
            <h1 class="page-title mt-1">Buku Hasil {{ $buku->judul }}</h1>
            <p class="page-sub">
                @if($buku->final)
                    <span class="badge-sukses"><i data-lucide="lock" class="w-3 h-3"></i> Ditetapkan</span>
                @else
                    <span class="badge-peringatan">Draf</span>
                @endif
                <span class="ml-2">{{ $siap }} dari {{ $jumlah }} bagian siap</span>
                <span class="ml-2" x-show="total" x-cloak>· perkiraan <b x-text="total"></b> halaman</span>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($buku->file_buku && ($buku->final || $bolehUbah))
                <a href="{{ route('admin.buku-sidang.unduh', $buku) }}" target="_blank" class="btn-light"><i data-lucide="book-open" class="w-4 h-4"></i> Baca buku</a>
                <a href="{{ route('admin.buku-sidang.unduh', ['buku' => $buku, 'unduh' => 1]) }}" class="btn-light"><i data-lucide="download" class="w-4 h-4"></i> Unduh PDF</a>
            @endif
            @if($bolehUbah)
                <button type="button" @click="susun()" :disabled="proses" class="btn-primary">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                    <span x-text="proses ? 'Menyusun…' : 'Susun Buku'">Susun Buku</span>
                </button>
                <form method="POST" action="{{ route('admin.buku-sidang.tetapkan', $buku) }}" x-show="siapTetapkan" x-cloak
                      onsubmit="return confirm('Tetapkan buku ini? Buku dikunci, dicatat di Sidang & Keputusan dan diajukan ke MPS untuk disahkan, lalu dapat dibaca jemaat dalam klasis.')">
                    @csrf
                    <button type="submit" class="btn-primary bg-emerald-700 hover:bg-emerald-800"><i data-lucide="badge-check" class="w-4 h-4"></i> Tetapkan &amp; Arsipkan</button>
                </form>
            @endif
            @if($bolehBuka)
                <form method="POST" action="{{ route('admin.buku-sidang.buka', $buku) }}" onsubmit="return confirm('Buka kembali buku untuk perbaikan?')">
                    @csrf
                    <button type="submit" class="btn-light"><i data-lucide="lock-open" class="w-4 h-4"></i> Buka kembali</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Hasil penyusunan --}}
    <div x-show="proses || galat || pesan" x-cloak class="mb-5 space-y-2">
        <div x-show="proses" class="alert alert-info"><i data-lucide="loader" class="w-5 h-5 shrink-0 animate-spin"></i><span x-text="log || 'Menyusun buku…'"></span></div>
        <div x-show="galat" class="alert alert-danger"><i data-lucide="circle-alert" class="w-5 h-5 shrink-0"></i><span x-text="galat"></span></div>
        <div x-show="pesan" class="alert alert-success"><i data-lucide="circle-check" class="w-5 h-5 shrink-0"></i><span x-text="pesan"></span></div>
        <div x-show="catatanUkuran.length" class="alert alert-warning"><i data-lucide="ruler" class="w-5 h-5 shrink-0"></i>
            <span>Bagian berikut bukan kertas F4 dan sudah disesuaikan (diperkecil/ditengahkan): <b x-text="catatanUkuran.join('; ')"></b>. Untuk hasil terbaik, cetak ulang dokumen tersebut di kertas F4.</span>
        </div>
    </div>

    @if($bolehUbah && $buku->file_buku && ! $buku->disusun_pada)
        <div class="alert alert-warning"><i data-lucide="refresh-cw" class="w-5 h-5 shrink-0"></i><span>Susunan atau berkas berubah sesudah buku terakhir disusun. Tekan <b>Susun Buku</b> lagi sebelum menetapkan.</span></div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- Daftar bagian --}}
        <div class="xl:col-span-2 space-y-6">
            <div class="card">
                <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-slate-800">Susunan buku (urutan daftar isi)</h2>
                        <p class="text-xs text-slate-500">Kolom <b>Hal.</b> = halaman awal tiap bagian di buku. Bagian awal bernomor i, ii, …; isi bernomor 1, 2, ….</p>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" x-model="bolakBalik" class="rounded border-slate-300">
                        Cetak bolak-balik
                        <span class="text-xs text-slate-400" title="Setiap bagian utama dimulai di halaman kanan (ganjil); halaman kosong disisipkan bila perlu.">(?)</span>
                    </label>
                </div>
                <div class="table-wrap">
                    <table class="table-base">
                        <thead>
                            <tr>
                                @if($bolehUbah)<th class="w-14"></th>@endif
                                <th class="w-14 text-center">Hal.</th>
                                <th>Bagian</th>
                                <th>Berkas</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        @php $kelompokSebelum = null; @endphp
                        @foreach($buku->bagian as $b)
                            @if($b->kelompok !== $kelompokSebelum)
                                <tr class="bg-slate-50/70"><td colspan="{{ $bolehUbah ? 5 : 4 }}" class="!py-2 text-xs font-semibold text-slate-500">{{ \App\Models\BukuSidangBagian::KELOMPOK[$b->kelompok] }}</td></tr>
                                @php $kelompokSebelum = $b->kelompok; @endphp
                            @endif
                            <tr x-data="{ ubah: false }">
                                @if($bolehUbah)
                                    <td class="!px-2 whitespace-nowrap">
                                        <form method="POST" action="{{ route('admin.buku-sidang.bagian.geser', $b) }}" class="inline">@csrf<input type="hidden" name="arah" value="naik"><button class="btn-icon !w-6 !h-6" title="Naik"><i data-lucide="chevron-up" class="w-4 h-4"></i></button></form>
                                        <form method="POST" action="{{ route('admin.buku-sidang.bagian.geser', $b) }}" class="inline">@csrf<input type="hidden" name="arah" value="turun"><button class="btn-icon !w-6 !h-6" title="Turun"><i data-lucide="chevron-down" class="w-4 h-4"></i></button></form>
                                    </td>
                                @endif
                                <td class="text-center font-mono text-sm text-slate-700" x-text="mulai[{{ $b->id }}] || '–'"></td>
                                <td class="{{ $b->sub ? 'pl-10' : '' }}">
                                    <div x-show="!ubah">
                                        <p class="font-medium text-slate-800">{{ $b->judul }}</p>
                                        @if($b->daftar_isi)
                                            <p class="text-xs text-slate-500">Dibuat otomatis saat buku disusun.</p>
                                        @elseif($b->kode_template)
                                            <p class="text-xs text-slate-500">Templat: {{ \App\Support\BukuSidangTemplat::KODE[$b->kode_template] ?? $b->kode_template }}</p>
                                        @else
                                            <p class="text-xs text-slate-500">Unggah dokumen yang diterima (mis. sambutan bertanda tangan).</p>
                                        @endif
                                    </div>
                                    @if($bolehUbah)
                                        <form x-show="ubah" x-cloak method="POST" action="{{ route('admin.buku-sidang.bagian.update', $b) }}" class="space-y-2">
                                            @csrf @method('PUT')
                                            <input type="text" name="judul" value="{{ $b->judul }}" class="input text-sm" required>
                                            <div class="flex flex-wrap items-center gap-3">
                                                <select name="kelompok" class="input !w-auto text-sm">
                                                    @foreach(\App\Models\BukuSidangBagian::KELOMPOK as $k => $l)
                                                        <option value="{{ $k }}" @selected($b->kelompok === $k)>{{ $l }}</option>
                                                    @endforeach
                                                </select>
                                                <label class="text-sm inline-flex items-center gap-1"><input type="checkbox" name="sub" value="1" @checked($b->sub) class="rounded border-slate-300"> Sub-bagian (menjorok)</label>
                                                <button type="submit" class="btn-primary btn-sm">Simpan</button>
                                                <button type="button" @click="ubah = false" class="btn-ghost btn-sm">Batal</button>
                                            </div>
                                        </form>
                                    @endif
                                </td>
                                <td class="text-sm">
                                    @if($b->daftar_isi)
                                        <span class="badge-brand">Otomatis · <span x-text="halamanDI"></span> hlm</span>
                                    @elseif($b->file_pdf)
                                        <span class="badge-sukses"><i data-lucide="check" class="w-3 h-3"></i> {{ $b->jumlah_halaman ?? '?' }} hlm</span>
                                        <p class="text-xs text-slate-500 mt-1 max-w-[14rem] truncate" title="{{ $b->nama_file_asli }}">{{ $b->nama_file_asli }}</p>
                                        @if($b->catatan_ukuran)
                                            <p class="text-xs text-amber-700 mt-0.5">{{ $b->catatan_ukuran }}</p>
                                        @endif
                                    @else
                                        <span class="badge-netral">Belum ada</span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    @if($b->kode_template && $templat->ada($b->kode_template))
                                        <a href="{{ route('admin.buku-sidang.bagian.templat', $b) }}" class="btn-light btn-sm" title="Unduh templat Word (F4) yang sudah terisi data sistem"><i data-lucide="file-down" class="w-4 h-4"></i> Templat</a>
                                    @endif
                                    @if($b->file_pdf && $bolehUbah)
                                        <a href="{{ route('admin.buku-sidang.bagian.berkas', $b) }}" target="_blank" class="btn-icon" title="Lihat berkas"><i data-lucide="eye" class="w-4 h-4"></i></a>
                                    @endif
                                    @if($bolehUbah && ! $b->daftar_isi)
                                        <form method="POST" action="{{ route('admin.buku-sidang.bagian.unggah', $b) }}" enctype="multipart/form-data" class="inline" data-bagian="{{ $b->id }}">
                                            @csrf
                                            <input type="hidden" name="jumlah_halaman"><input type="hidden" name="catatan_ukuran">
                                            <label class="{{ $b->file_pdf ? 'btn-light' : 'btn-primary' }} btn-sm cursor-pointer" :class="unggahan == '{{ $b->id }}' && 'opacity-60 pointer-events-none'">
                                                <i data-lucide="upload" class="w-4 h-4"></i>
                                                <span x-text="unggahan == '{{ $b->id }}' ? 'Mengunggah…' : '{{ $b->file_pdf ? 'Ganti' : 'Unggah PDF' }}'">{{ $b->file_pdf ? 'Ganti' : 'Unggah PDF' }}</span>
                                                <input type="file" name="berkas" accept="application/pdf,.pdf" class="sr-only" @change="kirimBerkas($event)">
                                            </label>
                                        </form>
                                    @endif
                                    @if($bolehUbah)
                                        <span x-data="{ menu: false }" class="relative inline-block">
                                            <button type="button" @click="menu = !menu" @click.outside="menu = false" class="btn-icon" title="Lainnya"><i data-lucide="more-vertical" class="w-4 h-4"></i></button>
                                            <div x-show="menu" x-cloak class="absolute right-0 z-20 mt-1 w-44 rounded-lg border border-slate-200 bg-white py-1 text-left shadow-lg">
                                                <button type="button" @click="ubah = true; menu = false" class="w-full px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50 text-left">Ubah judul / kelompok</button>
                                                @if($b->file_pdf)
                                                    <form method="POST" action="{{ route('admin.buku-sidang.bagian.hapus-berkas', $b) }}" onsubmit="return confirm('Hapus berkas bagian ini?')">@csrf @method('DELETE')<button class="w-full px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50 text-left">Hapus berkas</button></form>
                                                @endif
                                                <form method="POST" action="{{ route('admin.buku-sidang.bagian.destroy', $b) }}" onsubmit="return confirm('Hapus bagian &quot;{{ addslashes($b->judul) }}&quot; dari buku?')">@csrf @method('DELETE')<button class="w-full px-3 py-1.5 text-sm text-rose-600 hover:bg-rose-50 text-left">Hapus bagian</button></form>
                                            </div>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                @if($bolehUbah)
                    <form method="POST" action="{{ route('admin.buku-sidang.bagian.store', $buku) }}" class="px-5 py-4 border-t border-slate-100 flex flex-wrap items-end gap-3">
                        @csrf
                        <div class="flex-1 min-w-[16rem]">
                            <label class="label">Tambah bagian</label>
                            <input type="text" name="judul" class="input" placeholder="mis. Ketetapan Nomor 07-TAP/RAKERSIS/{{ $buku->tahun }} tentang …" required>
                        </div>
                        <div>
                            <label class="label">Kelompok</label>
                            <select name="kelompok" class="input">
                                @foreach(\App\Models\BukuSidangBagian::KELOMPOK as $k => $l)
                                    <option value="{{ $k }}" @selected($k === 'isi')>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="text-sm inline-flex items-center gap-1 h-10"><input type="checkbox" name="sub" value="1" class="rounded border-slate-300"> Sub-bagian</label>
                        <button type="submit" class="btn-light"><i data-lucide="plus" class="w-4 h-4"></i> Tambah</button>
                    </form>
                @endif
            </div>

            {{-- Pratinjau --}}
            <div class="card" x-show="hasilUrl" x-cloak>
                <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="font-semibold text-slate-800">Pratinjau buku (<span x-text="total"></span> halaman)</h2>
                    <a :href="hasilUrl" download="{{ \Illuminate\Support\Str::slug('Buku Hasil '.$buku->judul) }}.pdf" class="btn-light btn-sm"><i data-lucide="download" class="w-4 h-4"></i> Unduh hasil ini</a>
                </div>
                <iframe :src="hasilUrl" class="w-full" style="height: 80vh" title="Pratinjau buku"></iframe>
            </div>
        </div>

        {{-- Samping: langkah & keterangan --}}
        <div class="space-y-6">
            @if($bolehUbah)
                <div class="card card-body text-sm text-slate-600 space-y-2">
                    <h2 class="font-semibold text-slate-800">Langkah singkat</h2>
                    <ol class="list-decimal pl-5 space-y-1">
                        <li>Lengkapi <b>keterangan buku</b> di bawah (tema, tanggal, pimpinan rapat).</li>
                        <li>Tekan <b>Templat</b> pada tiap bagian: berkas Word F4 sudah terisi data sistem. Teks berlatar kuning wajib diperiksa.</li>
                        <li>Setelah disahkan dan ditandatangani, pindai lalu tekan <b>Unggah PDF</b>. Cukup pilih berkas, langsung terkirim.</li>
                        <li>Tekan <b>Susun Buku</b>: daftar isi dan nomor halaman dibuat otomatis.</li>
                        <li>Periksa pratinjau, lalu <b>Tetapkan &amp; Arsipkan</b>.</li>
                    </ol>
                    <p class="text-xs text-slate-500 pt-2 border-t border-slate-100">Kertas F4 (21,59 × 33 cm). Margin tegak: kiri 4 cm (jilid), atas/kanan/bawah 3 cm. Tabel mendatar: atas 4 cm (jilid), lainnya 3 cm. Nomor halaman dicetak sistem 1,5 cm dari tepi bawah, jadi templat tidak perlu nomor halaman.</p>
                </div>
            @endif

            <div class="card" x-data="{ buka: {{ $bolehUbah && ! $lengkapKeterangan ? 'true' : 'false' }} }">
                <button type="button" @click="buka = !buka" class="w-full px-5 py-4 flex items-center justify-between text-left">
                    <span class="font-semibold text-slate-800">Keterangan buku</span>
                    <span class="flex items-center gap-2">
                        @if($bolehUbah && ! $lengkapKeterangan)<span class="badge-peringatan">Belum lengkap</span>@endif
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                    </span>
                </button>
                @if($bolehUbah)
                    <form x-show="buka" x-cloak method="POST" action="{{ route('admin.buku-sidang.update', $buku) }}" class="card-body border-t border-slate-100 grid grid-cols-2 gap-3">
                        @csrf @method('PUT')
                        <div>
                            <label class="label">Jenis</label>
                            <select name="jenis" class="input">
                                @foreach(\App\Models\BukuSidang::JENIS as $k => $n)<option value="{{ $k }}" @selected($buku->jenis === $k)>{{ $n }}</option>@endforeach
                            </select>
                        </div>
                        <div><label class="label">Ke-</label><input name="ke" value="{{ old('ke', $buku->ke) }}" class="input"></div>
                        <div><label class="label">Tahun</label><input type="number" name="tahun" value="{{ old('tahun', $buku->tahun) }}" class="input" required></div>
                        <div><label class="label">Tahun program</label><input type="number" name="tahun_program" value="{{ old('tahun_program', $buku->tahun_program) }}" class="input" required></div>
                        <div><label class="label">Mulai</label><input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', optional($buku->tanggal_mulai)->toDateString()) }}" class="input"></div>
                        <div><label class="label">Selesai</label><input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', optional($buku->tanggal_selesai)->toDateString()) }}" class="input">@error('tanggal_selesai')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div class="col-span-2"><label class="label">Tema</label><input name="tema" value="{{ old('tema', $buku->tema) }}" class="input"></div>
                        <div class="col-span-2"><label class="label">Subtema</label><input name="subtema" value="{{ old('subtema', $buku->subtema) }}" class="input"></div>
                        <div><label class="label">Tempat</label><input name="tempat" value="{{ old('tempat', $buku->tempat) }}" class="input"></div>
                        <div><label class="label">Ditetapkan di</label><input name="ditetapkan_di" value="{{ old('ditetapkan_di', $buku->ditetapkan_di) }}" class="input"></div>
                        <div><label class="label">Ketua rapat</label><input name="nama_ketua" value="{{ old('nama_ketua', $buku->nama_ketua) }}" class="input"></div>
                        <div><label class="label">NIPG ketua</label><input name="nipg_ketua" value="{{ old('nipg_ketua', $buku->nipg_ketua) }}" class="input"></div>
                        <div><label class="label">Sekretaris rapat</label><input name="nama_sekretaris" value="{{ old('nama_sekretaris', $buku->nama_sekretaris) }}" class="input"></div>
                        <div><label class="label">NIPG sekretaris</label><input name="nipg_sekretaris" value="{{ old('nipg_sekretaris', $buku->nipg_sekretaris) }}" class="input"></div>
                        <div class="col-span-2 flex justify-end"><button type="submit" class="btn-primary btn-sm">Simpan keterangan</button></div>
                    </form>
                @else
                    <dl x-show="buka" x-cloak class="card-body border-t border-slate-100 text-sm grid grid-cols-3 gap-2">
                        <dt class="text-slate-500">Tema</dt><dd class="col-span-2">{{ $buku->tema ?: '-' }}</dd>
                        <dt class="text-slate-500">Tempat</dt><dd class="col-span-2">{{ $buku->tempat ?: '-' }}</dd>
                        <dt class="text-slate-500">Tanggal</dt><dd class="col-span-2">{{ optional($buku->tanggal_mulai)->isoFormat('D MMMM Y') ?: '-' }}</dd>
                        <dt class="text-slate-500">Pimpinan</dt><dd class="col-span-2">{{ $buku->nama_ketua ?: '-' }} / {{ $buku->nama_sekretaris ?: '-' }}</dd>
                    </dl>
                @endif
            </div>

            @if($buku->risalah)
                <div class="card card-body text-sm">
                    <p class="text-slate-600">Tercatat di <a href="{{ route('admin.tata-gereja.sidang.index') }}" class="text-brand-800 font-medium hover:underline">Sidang & Keputusan</a> sebagai "{{ $buku->risalah->judul_sidang }}" · <span class="{{ $buku->risalah->kelas_status }}">{{ $buku->risalah->label_status }}</span></p>
                </div>
            @endif

            @if($bolehUbah)
                <form method="POST" action="{{ route('admin.buku-sidang.destroy', $buku) }}" onsubmit="return confirm('Hapus seluruh draf buku ini beserta semua berkasnya?')" class="text-right">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-ghost btn-sm text-rose-600"><i data-lucide="trash-2" class="w-4 h-4"></i> Hapus draf buku</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/pdf-lib@1.17.1/dist/pdf-lib.min.js"></script>
<script src="{{ asset('js/buku-sidang.js') }}?v={{ @filemtime(public_path('js/buku-sidang.js')) }}"></script>
@endpush
