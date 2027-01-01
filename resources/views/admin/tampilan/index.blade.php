@extends('layouts.app')

@section('title', 'Tampilan & Popup')

@php
    use App\Support\Tema;
    $tabs = ['kop' => ['Kop Surat', 'file-badge'], 'tema' => ['Tema Musiman', 'sparkles'], 'popup' => ['Popup Pengumuman', 'gallery-horizontal-end'], 'foto' => ['Foto Beranda', 'image']];
    $tempatPopup = ['semua' => 'Situs & panel admin', 'publik' => 'Situs publik saja', 'admin' => 'Panel admin saja'];
@endphp

@push('styles')
<style>
    .papan-catur { background-color: #fff; background-image: linear-gradient(45deg, #e2e8f0 25%, transparent 25%), linear-gradient(-45deg, #e2e8f0 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #e2e8f0 75%), linear-gradient(-45deg, transparent 75%, #e2e8f0 75%); background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0; }
</style>
@endpush

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="page-title">Tampilan & Popup</h1>
        <p class="page-sub">Kop surat resmi untuk semua surat dan laporan, suasana situs pada hari raya gerejawi, popup pengumuman bergilir, dan foto halaman depan.</p>
    </div>

    @unless($siap)
        <div class="alert alert-warning">Pengaturan ini memerlukan pembaruan basis data. Jalankan <code>php artisan migrate --force</code> di server.</div>
    @endunless

    <nav class="flex gap-1 overflow-x-auto border-b border-slate-200">
        @foreach($tabs as $kunci => [$nama, $ikon])
            <a href="{{ route('admin.tampilan', ['tab' => $kunci]) }}"
               class="inline-flex items-center gap-2 whitespace-nowrap px-4 py-2.5 text-sm font-semibold border-b-2 -mb-px {{ $tab === $kunci ? 'border-brand-700 text-brand-800' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                {{ $nama }}
            </a>
        @endforeach
    </nav>

    {{-- ===================== KOP SURAT ===================== --}}
    @if($tab === 'kop')
        @php
            $contohKlasis = $contohKop['klasis'] ?? ['badan' => 'Majelis Pekerja Klasis (nama klasis)', 'sub' => null, 'alamat' => 'Alamat kantor klasis', 'kontak' => 'Email: (email klasis)'];
            $contohJemaat = $contohKop['jemaat'] ?? ['badan' => 'Majelis Jemaat (nama jemaat)', 'sub' => 'Klasis (nama klasis)', 'alamat' => 'Alamat gereja', 'kontak' => 'Email: (email jemaat)'];
            $logoKop = \App\Support\Kop::logo();
        @endphp
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-5" x-data="{
                jenjang: 'sinode',
                f: @js(collect($kopIsian)->map(fn ($v, $k) => old($k, $v))->all()),
                contoh: { klasis: @js($contohKlasis), jemaat: @js($contohJemaat) },
                get badan() { return this.jenjang === 'sinode' ? this.f.badan_sinode : this.contoh[this.jenjang].badan },
                get sub() { return this.jenjang === 'jemaat' ? this.contoh.jemaat.sub : '' },
                get alamat() { return this.jenjang === 'sinode' ? this.f.alamat : this.contoh[this.jenjang].alamat },
                get kontak() {
                    if (this.jenjang !== 'sinode') return this.contoh[this.jenjang].kontak;
                    return [this.f.email ? 'Email: ' + this.f.email : '', this.f.tambahan].filter(Boolean).join(' · ');
                },
            }">
            <form method="POST" action="{{ route('admin.tampilan.kop') }}" class="card p-5 space-y-4 lg:col-span-2">
                @csrf @method('PUT')
                <div>
                    <label class="label">Nama gereja</label>
                    <input name="gereja" x-model="f.gereja" class="input" required maxlength="120">
                    @error('gereja') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Keanggotaan</label>
                    <input name="keanggotaan" x-model="f.keanggotaan" class="input" maxlength="150">
                </div>
                <div>
                    <label class="label">Badan (jenjang sinode)</label>
                    <input name="badan_sinode" x-model="f.badan_sinode" class="input" required maxlength="120">
                </div>
                <div>
                    <label class="label">Alamat kantor sinode</label>
                    <input name="alamat" x-model="f.alamat" class="input" required maxlength="200">
                    @error('alamat') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Email sinode</label>
                    <input type="email" name="email" x-model="f.email" class="input" maxlength="120">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Baris tambahan <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input name="tambahan" x-model="f.tambahan" class="input" maxlength="150" placeholder="mis. Telp. 0812… · www.gpipapua.org">
                </div>
                <div class="flex flex-wrap gap-2 pt-2">
                    <button class="btn-primary" @disabled(! $siap)>Simpan kop</button>
                    <button class="btn-ghost" name="aksi" value="bawaan" formnovalidate onclick="return confirm('Kembalikan kop ke bentuk resmi bawaan?')" @disabled(! $siap)>Kembalikan bawaan</button>
                </div>
            </form>

            <div class="lg:col-span-3 min-w-0 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-semibold text-slate-600">Pratinjau jenjang:</span>
                    @foreach(['sinode' => 'Sinode', 'klasis' => 'Klasis', 'jemaat' => 'Jemaat'] as $j => $n)
                        <button type="button" class="btn-sm" :class="jenjang === '{{ $j }}' ? 'btn-primary' : 'btn-light'" @click="jenjang = '{{ $j }}'">{{ $n }}</button>
                    @endforeach
                </div>
                <div class="card p-6 overflow-x-auto">
                    <table style="width:14.59cm; margin:0 auto; border-collapse:collapse; border-bottom:3px double #000; font-family:'Times New Roman', Times, serif; color:#000;">
                        <tr>
                            <td style="width:72px; padding:0 0 6px;">@if($logoKop)<img src="{{ $logoKop }}" alt="" style="width:68px">@endif</td>
                            <td style="text-align:center; padding:0 0 6px; line-height:1.25;">
                                <div style="font-size:14pt; font-weight:bold; text-transform:uppercase" x-text="f.gereja"></div>
                                <div style="font-size:8.5pt; font-weight:bold; text-transform:uppercase" x-text="f.keanggotaan"></div>
                                <div style="font-size:13pt; font-weight:bold; text-transform:uppercase; margin-top:1px" x-text="badan"></div>
                                <div style="font-size:11pt; font-weight:bold; text-transform:uppercase" x-show="sub" x-text="sub"></div>
                                <div style="font-size:10pt; margin-top:2px" x-show="alamat" x-text="alamat"></div>
                                <div style="font-size:10pt" x-show="kontak" x-text="kontak"></div>
                            </td>
                            <td style="width:72px"></td>
                        </tr>
                    </table>
                </div>
                <div class="alert alert-info text-sm"><div>
                    Kop ini dipakai di semua surat, sertifikat, dan laporan cetak. Untuk jenjang <b>klasis</b> dan <b>jemaat</b>, nama badan, alamat, dan email diambil dari data masing-masing
                    (menu <a href="{{ route('admin.klasis.index') }}" class="underline">Klasis</a> / <a href="{{ route('admin.jemaat.index') }}" class="underline">Jemaat</a> → Ubah).
                    Logo diambil dari <a href="{{ route('admin.settings') }}" class="underline">Pengaturan</a>.
                </div></div>
            </div>
        </div>
    @endif

    {{-- ===================== TEMA MUSIMAN ===================== --}}
    @if($tab === 'tema')
        <div class="card p-5 flex flex-wrap items-center gap-4">
            @if($temaAktif)
                <span class="h-12 w-12 rounded-full shrink-0" style="background: linear-gradient(135deg, {{ $temaAktif['utama'] }}, {{ $temaAktif['pita'] }})"></span>
                <div class="min-w-0">
                    <p class="text-sm text-slate-500">Tema yang tampil di situs saat ini</p>
                    <p class="font-semibold text-slate-900">{{ $temaAktif['nama'] }} · <span class="font-normal">“{{ $temaAktif['ucapan'] }}”</span></p>
                </div>
                <a href="{{ route('home') }}" target="_blank" class="btn-light btn-sm ml-auto">Lihat situs</a>
            @else
                <span class="h-12 w-12 rounded-full shrink-0 bg-slate-200"></span>
                <div><p class="text-sm text-slate-500">Tema yang tampil di situs saat ini</p><p class="font-semibold text-slate-900">Tampilan biasa (tidak ada hari raya)</p></div>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.tampilan.tema') }}" enctype="multipart/form-data" class="space-y-6"
              x-data="{ mode: @js(old('mode', $tema['mode'])), pilih: @js(old('tema', $tema['tema'])) }">
            @csrf @method('PUT')
            <div class="card p-5 space-y-4">
                <h3 class="card-title">Cara memilih tema</h3>
                <div class="grid gap-3 md:grid-cols-3">
                    @foreach(['otomatis' => ['Otomatis', 'Mengikuti kalender gerejawi (lihat jadwal di bawah).'], 'manual' => ['Pilih sendiri', 'Satu tema, boleh dengan jadwal tayang.'], 'mati' => ['Mati', 'Situs selalu tampil biasa.']] as $m => [$n, $k])
                        <label class="flex gap-3 rounded-xl border p-4 cursor-pointer" :class="mode === '{{ $m }}' ? 'border-brand-600 bg-brand-50' : 'border-slate-200'">
                            <input type="radio" name="mode" value="{{ $m }}" x-model="mode" class="mt-1">
                            <span><b class="block text-slate-900">{{ $n }}</b><span class="text-sm text-slate-500">{{ $k }}</span></span>
                        </label>
                    @endforeach
                </div>

                <div x-show="mode === 'manual'" x-cloak class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach(Tema::DAFTAR as $kunci => $t)
                            <label class="flex items-center gap-3 rounded-xl border p-3 cursor-pointer" :class="pilih === '{{ $kunci }}' ? 'border-brand-600 ring-2 ring-brand-100' : 'border-slate-200'">
                                <input type="radio" name="tema" value="{{ $kunci }}" x-model="pilih" class="sr-only">
                                @php $w = Tema::warnaTema($kunci); @endphp
                                <span class="h-9 w-9 rounded-full shrink-0" style="background: linear-gradient(135deg, {{ $w['utama'] }}, {{ $w['pita'] }})"></span>
                                <span class="min-w-0 flex-1 text-sm font-semibold text-slate-800">{{ $kunci === 'khusus' ? ($tema['khusus']['nama'] ?: $t['nama']) : $t['nama'] }}</span>
                                <a href="{{ route('home', ['pratinjau_tema' => $kunci]) }}" target="_blank" class="text-xs font-semibold text-brand-700 hover:underline" @click.stop>Pratinjau</a>
                            </label>
                        @endforeach
                    </div>
                    <div x-show="pilih === 'khusus'" class="grid gap-3 sm:grid-cols-3 rounded-xl bg-slate-50 p-4">
                        <div><label class="label">Nama tema</label><input name="khusus_nama" value="{{ old('khusus_nama', $tema['khusus']['nama']) }}" class="input" maxlength="80" placeholder="mis. HUT Sinode"></div>
                        <div><label class="label">Warna utama</label><input type="color" name="khusus_warna" value="{{ old('khusus_warna', $tema['khusus']['warna']) }}" class="h-10 w-full rounded-lg border border-slate-300 p-1"></div>
                        <div><label class="label">Hiasan</label>
                            <select name="khusus_efek" class="input">
                                <option value="">Tanpa hiasan</option>
                                @foreach(Tema::EFEK as $e => $n)<option value="{{ $e }}" @selected(old('khusus_efek', $tema['khusus']['efek']) === $e)>{{ $n }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 max-w-xl">
                        <div><label class="label">Tayang mulai <span class="font-normal text-slate-400">(opsional)</span></label><input type="date" name="mulai" value="{{ old('mulai', $tema['mulai']) }}" class="input"></div>
                        <div><label class="label">Sampai <span class="font-normal text-slate-400">(opsional)</span></label><input type="date" name="selesai" value="{{ old('selesai', $tema['selesai']) }}" class="input">@error('selesai') <p class="field-error">{{ $message }}</p> @enderror</div>
                    </div>
                    <p class="hint">Di luar jadwal, situs kembali mengikuti kalender gerejawi.</p>
                </div>

                <div class="flex flex-wrap gap-6 border-t border-slate-100 pt-4" x-show="mode !== 'mati'">
                    <label class="inline-flex items-center gap-2 text-sm"><input type="hidden" name="pita" value="0"><input type="checkbox" name="pita" value="1" @checked($tema['pita'])> Pita ucapan di atas situs</label>
                    <label class="inline-flex items-center gap-2 text-sm"><input type="hidden" name="efek" value="0"><input type="checkbox" name="efek" value="1" @checked($tema['efek'])> Hiasan bergerak halus (kilau, bokeh cahaya, serbuk emas, …)</label>
                </div>
            </div>

            <div class="card p-5" x-show="mode !== 'mati'">
                <h3 class="card-title">Ucapan, warna & logo tematik</h3>
                <p class="text-sm text-slate-500 mb-4">Kosongkan ucapan untuk memakai ucapan bawaan (tahun dan angka HUT terisi sendiri). Warna custom dan logo tematik (mis. logo HUT) bersifat opsional; logo tampil di samping logo situs selama tema berlaku.</p>
                @foreach(['warna.*', 'logo.*'] as $kolom)
                    @foreach($errors->get($kolom) as $pesan)<p class="field-error">{{ is_array($pesan) ? implode(' ', $pesan) : $pesan }}</p>@endforeach
                @endforeach
                <div class="divide-y divide-slate-100">
                    @foreach(Tema::DAFTAR as $kunci => $t)
                        @php
                            $jadwal = collect($kalender)->firstWhere('kunci', $kunci);
                            $w = Tema::warnaTema($kunci);
                            $logoTema = Tema::logoUrl($kunci);
                        @endphp
                        <div class="grid gap-2 py-3 md:grid-cols-12 md:items-center"
                             x-data="{ custom: @js((bool) old('pakai_warna.'.$kunci, $w['custom'])), utama: @js(old('warna.'.$kunci.'.utama', $w['utama'])), pita: @js(old('warna.'.$kunci.'.pita', $w['pita'])) }">
                            <div class="md:col-span-4 flex items-center gap-3">
                                <span class="h-6 w-6 rounded-full shrink-0 ring-1 ring-black/5" :style="`background: linear-gradient(135deg, ${utama}, ${pita})`" style="background: linear-gradient(135deg, {{ $w['utama'] }}, {{ $w['pita'] }})"></span>
                                <div>
                                    <p class="text-sm font-semibold text-slate-800">{{ $t['nama'] }}</p>
                                    <p class="text-xs text-slate-500">{{ $jadwal ? $jadwal['mulai']->translatedFormat('j M').' – '.$jadwal['selesai']->translatedFormat('j M Y') : 'Hanya bila dipilih sendiri' }}</p>
                                </div>
                            </div>
                            <div class="md:col-span-7">
                                <input name="ucapan[{{ $kunci }}]" value="{{ old('ucapan.'.$kunci, $tema['ucapan'][$kunci] ?? '') }}" class="input" maxlength="150"
                                       placeholder="{{ Tema::ucapanBawaan($kunci, $jadwal['mulai'] ?? now()) ?: 'Tulis ucapan' }}">
                            </div>
                            <div class="md:col-span-1 md:text-right">
                                <a href="{{ route('home', ['pratinjau_tema' => $kunci]) }}" target="_blank" class="text-xs font-semibold text-brand-700 hover:underline">Pratinjau</a>
                            </div>
                            <div class="md:col-span-8 md:col-start-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                                @if($kunci === 'khusus')
                                    <span class="text-xs text-slate-500">Warna tema khusus diatur pada pilihan “Pilih sendiri” di atas.</span>
                                @else
                                    <label class="inline-flex items-center gap-2 text-slate-700">
                                        <input type="checkbox" name="pakai_warna[{{ $kunci }}]" value="1" x-model="custom"> Warna custom
                                    </label>
                                    <template x-if="custom">
                                        <span class="inline-flex items-center gap-3">
                                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-500">Utama
                                                <input type="color" name="warna[{{ $kunci }}][utama]" x-model="utama" class="h-8 w-10 rounded border border-slate-300 p-0.5 cursor-pointer"></label>
                                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-500">Pita
                                                <input type="color" name="warna[{{ $kunci }}][pita]" x-model="pita" class="h-8 w-10 rounded border border-slate-300 p-0.5 cursor-pointer"></label>
                                            <button type="button" class="text-xs font-semibold text-slate-500 hover:text-brand-700" @click="utama = @js($t['utama']); pita = @js($t['pita'])">Kembalikan bawaan</button>
                                        </span>
                                    </template>
                                @endif
                                <span class="inline-flex items-center gap-2 md:ml-auto">
                                    @if($logoTema)
                                        <img src="{{ $logoTema }}" alt="Logo tematik {{ $t['nama'] }}" class="h-8 w-auto max-w-[80px] object-contain rounded bg-slate-50 ring-1 ring-slate-200">
                                        <label class="inline-flex items-center gap-1 text-xs text-slate-500"><input type="checkbox" name="hapus_logo[{{ $kunci }}]" value="1"> Hapus</label>
                                    @endif
                                    <label class="btn-light btn-sm cursor-pointer" title="PNG/JPG/WebP, maks. {{ Tema::LOGO_MAKS_KB }} KB. Latar transparan paling rapi.">
                                        <span x-data="{ nama: '' }"><span x-text="nama || @js($logoTema ? 'Ganti logo' : 'Logo tematik')"></span>
                                            <input type="file" name="logo[{{ $kunci }}]" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="nama = $event.target.files[0]?.name || ''"></span>
                                    </label>
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <button class="btn-primary" @disabled(! $siap)>Simpan tema</button>
            </div>
        </form>
    @endif

    {{-- ===================== POPUP ===================== --}}
    @if($tab === 'popup')
        <form method="POST" action="{{ route('admin.tampilan.popup') }}" class="card p-5 flex flex-wrap items-end gap-4">
            @csrf @method('PUT')
            <div>
                <label class="label">Popup yang ditampilkan bergilir</label>
                <select name="popup_jumlah" class="input">
                    <option value="semua" @selected((string) $tema['popup_jumlah'] === 'semua')>Semua popup yang sedang tayang</option>
                    <option value="3" @selected((string) $tema['popup_jumlah'] === '3')>3 popup terbaru yang dijadwalkan</option>
                </select>
            </div>
            <div>
                <label class="label">Ganti slide setiap</label>
                <div class="flex items-center gap-2"><input type="number" name="popup_jeda" min="3" max="30" value="{{ $tema['popup_jeda'] }}" class="input w-24"> <span class="text-sm text-slate-500">detik</span></div>
            </div>
            <button class="btn-light" @disabled(! $siap)>Simpan</button>
            <a href="{{ route('home', ['pratinjau_popup' => 1]) }}" target="_blank" class="btn-ghost ml-auto">Pratinjau di situs</a>
        </form>

        <div class="grid gap-6 lg:grid-cols-3">
            <form method="POST" action="{{ route('admin.popup.store') }}" enctype="multipart/form-data" class="card p-5 space-y-4 self-start"
                  x-data="{ pratinjau: null }">
                @csrf
                <h3 class="card-title">Popup baru</h3>
                <div>
                    <label class="label">Judul</label>
                    <input name="judul" value="{{ old('judul') }}" class="input" required maxlength="150" placeholder="mis. Ibadah Natal Sinode 2026">
                    @error('judul') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Gambar</label>
                    <label class="block cursor-pointer rounded-xl border-2 border-dashed border-slate-200 p-3 text-center hover:bg-slate-50">
                        <input type="file" name="gambar" accept="image/png,image/jpeg,image/webp" class="sr-only" required
                               @change="pratinjau = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                        <div x-show="! pratinjau" class="py-6 text-sm text-slate-500">Pilih gambar (JPG, PNG, WebP; maks. 5 MB)</div>
                        <div x-show="pratinjau" class="papan-catur rounded-lg"><img :src="pratinjau" class="mx-auto max-h-48 object-contain"></div>
                    </label>
                    <p class="hint">PNG/WebP <b>transparan</b> didukung: tampil tanpa kotak, melayang dengan bayangan mengikuti bentuknya.</p>
                    <label class="mt-2 inline-flex items-start gap-2 text-sm text-slate-700"><input type="checkbox" name="hapus_latar" value="1" class="mt-0.5" @checked(old('hapus_latar'))> <span>Latar putih di sekeliling gambar dijadikan bening <span class="text-slate-400">(untuk logo/gambar bulat yang masih berlatar kotak putih)</span></span></label>
                    @error('gambar') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">Tayang mulai</label><input type="date" name="mulai_tanggal" value="{{ old('mulai_tanggal', now()->toDateString()) }}" class="input" required></div>
                    <div><label class="label">Sampai</label><input type="date" name="selesai_tanggal" value="{{ old('selesai_tanggal', now()->addDays(7)->toDateString()) }}" class="input" required>@error('selesai_tanggal') <p class="field-error">{{ $message }}</p> @enderror</div>
                </div>
                <div>
                    <label class="label">Tautan <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="url" name="tautan" value="{{ old('tautan') }}" class="input" placeholder="https://…">
                    @error('tautan') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Tampil di</label>
                    <select name="tampil_di" class="input">@foreach($tempatPopup as $k => $n)<option value="{{ $k }}" @selected(old('tampil_di', 'semua') === $k)>{{ $n }}</option>@endforeach</select>
                </div>
                <button class="btn-primary w-full justify-center">Tayangkan</button>
            </form>

            <div class="lg:col-span-2 space-y-3">
                @forelse($popups as $p)
                    @php
                        $hari = now()->startOfDay();
                        $mulai = \Carbon\Carbon::parse($p->mulai_tanggal)->startOfDay();
                        $selesai = \Carbon\Carbon::parse($p->selesai_tanggal)->startOfDay();
                        [$status, $lencana] = match (true) {
                            ! $p->is_active => ['Dimatikan', 'badge-netral'],
                            $hari->lt($mulai) => ['Terjadwal', 'badge-brand'],
                            $hari->gt($selesai) => ['Selesai', 'badge-netral'],
                            in_array($p->id, $popupTayang) => ['Tayang', 'badge-sukses'],
                            default => ['Antre (di luar 3 terbaru)', 'badge-peringatan'],
                        };
                        $transparan = Tema::transparan($p->gambar_path);
                        $latarPutih = ! $transparan && \App\Support\Gambar::sudutPutih($p->gambar_path);
                    @endphp
                    <div class="card p-4" x-data="{ ubah: false }">
                        <div class="flex gap-4">
                            <div class="papan-catur h-24 w-36 shrink-0 overflow-hidden rounded-lg border border-slate-200 grid place-items-center">
                                <img src="{{ asset('storage/'.$p->gambar_path) }}" alt="" class="max-h-full max-w-full object-contain" loading="lazy">
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-slate-900 truncate">{{ $p->judul }}</p>
                                    <span class="badge {{ $lencana }}">{{ $status }}</span>
                                    @if($transparan)<span class="badge badge-emas">Transparan</span>@elseif($latarPutih)<span class="badge badge-peringatan">Berlatar putih</span>@endif
                                </div>
                                <p class="text-sm text-slate-500 mt-1">{{ $mulai->translatedFormat('j M') }} – {{ $selesai->translatedFormat('j M Y') }} · {{ $tempatPopup[$p->tampil_di ?? 'semua'] ?? 'Situs & panel admin' }}</p>
                                @if($p->tautan ?? null)<p class="text-xs text-brand-700 truncate mt-0.5">{{ $p->tautan }}</p>@endif
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <button type="button" class="btn-light btn-sm" @click="ubah = ! ubah">Ubah</button>
                                    @if($latarPutih)
                                        <form method="POST" action="{{ route('admin.popup.bening', $p) }}">@csrf
                                            <button class="btn-light btn-sm" title="Latar putih di sekeliling gambar dijadikan bening">Jadikan latar bening</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.popup.toggle', $p) }}">@csrf @method('PATCH')
                                        <button class="btn-light btn-sm">{{ $p->is_active ? 'Matikan' : 'Aktifkan' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.popup.destroy', $p) }}" onsubmit="return confirm('Hapus popup ini?')">@csrf @method('DELETE')
                                        <button class="btn-ghost btn-sm text-red-600">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <form x-show="ubah" x-cloak method="POST" action="{{ route('admin.popup.update', $p) }}" enctype="multipart/form-data" class="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2">
                            @csrf @method('PUT')
                            <div class="sm:col-span-2"><label class="label">Judul</label><input name="judul" value="{{ $p->judul }}" class="input" required maxlength="150"></div>
                            <div><label class="label">Tayang mulai</label><input type="date" name="mulai_tanggal" value="{{ $mulai->toDateString() }}" class="input" required></div>
                            <div><label class="label">Sampai</label><input type="date" name="selesai_tanggal" value="{{ $selesai->toDateString() }}" class="input" required></div>
                            <div><label class="label">Tautan</label><input type="url" name="tautan" value="{{ $p->tautan ?? '' }}" class="input" placeholder="https://…"></div>
                            <div><label class="label">Tampil di</label><select name="tampil_di" class="input">@foreach($tempatPopup as $k => $n)<option value="{{ $k }}" @selected(($p->tampil_di ?? 'semua') === $k)>{{ $n }}</option>@endforeach</select></div>
                            <div class="sm:col-span-2"><label class="label">Ganti gambar <span class="font-normal text-slate-400">(opsional)</span></label><input type="file" name="gambar" accept="image/png,image/jpeg,image/webp" class="input">
                                <label class="mt-2 inline-flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="hapus_latar" value="1"> Latar putih gambar baru dijadikan bening</label></div>
                            <div class="sm:col-span-2 flex justify-end gap-2"><button type="button" class="btn-ghost" @click="ubah = false">Batal</button><button class="btn-primary">Simpan</button></div>
                        </form>
                    </div>
                @empty
                    <div class="card p-10 text-center text-slate-500">Belum ada popup. Tambahkan dari formulir di samping.</div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- ===================== FOTO BERANDA ===================== --}}
    @if($tab === 'foto')
        <form method="POST" action="{{ route('admin.tampilan.foto') }}" enctype="multipart/form-data" class="card card-body space-y-6">
            @csrf @method('PUT')
            <p class="text-sm text-slate-600">JPG, PNG, atau WebP, lebar minimal 800 piksel, maksimal 2 MB. Foto pembuka diambil dari berita terbaru; foto bagian Tentang diatur di <a href="{{ route('admin.settings') }}" class="font-semibold text-brand-700 hover:underline">Pengaturan Situs</a>.</p>
            <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach(\App\Support\FotoBeranda::DAFTAR as $kunci => [$nama])
                    @php $milikSendiri = \App\Support\FotoBeranda::unggahan($kunci, $setting); @endphp
                    <div x-data="{ lihat: @js(\App\Support\FotoBeranda::url($kunci, $setting)) }">
                        <p class="label">{{ $nama }}</p>
                        <img :src="lihat" src="{{ \App\Support\FotoBeranda::url($kunci, $setting) }}" alt="Foto {{ $nama }}" class="aspect-[3/2] w-full rounded-lg border border-slate-200 object-cover">
                        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2">
                            <label class="btn-light btn-sm cursor-pointer">Ganti foto
                                <input type="file" name="foto[{{ $kunci }}]" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="if ($event.target.files[0]) lihat = URL.createObjectURL($event.target.files[0])">
                            </label>
                            @if($milikSendiri)
                                <label class="inline-flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="bawaan[{{ $kunci }}]" value="1"> Pakai foto bawaan</label>
                            @else
                                <span class="text-sm text-slate-500">Foto bawaan</span>
                            @endif
                        </div>
                        @error('foto.'.$kunci)<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
            <div class="flex justify-end"><button class="btn-primary" @disabled(! $siap)>Simpan foto</button></div>
        </form>
    @endif
</div>
@endsection
