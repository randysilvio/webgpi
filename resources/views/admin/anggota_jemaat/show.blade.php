@extends('layouts.app')

@section('title', 'Tinjauan Biodata Anggota')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{ activeTab: 'profil' }">

    @php
        $a = $anggotaJemaat;
        $masihTercatat = in_array($a->status_keanggotaan, ['Aktif', 'Tidak Aktif'], true);
        $atestasiTerbuka = $a->atestasi()->where('status', 'diajukan')->first();
        $bisaAtestasi = \App\Support\Akses::bolehUbah('anggota') && auth()->user()->can('edit anggota jemaat') && ! $atestasiTerbuka && $masihTercatat;
        $bisaKtp = \App\Support\Akses::bolehUbah('anggota') && $masihTercatat;
        $bisaKepala = $bisaKtp && $a->status_keanggotaan === 'Aktif' && $a->status_dalam_keluarga !== 'Kepala Keluarga'
            && ! \App\Support\Keluarga::kepalaAktif(\App\Support\Keluarga::anggota($a));
        $bisaTautan = \App\Models\TautanKeluarga::tersedia() && \App\Support\Akses::bolehUbah('sensus') && $masihTercatat;
        $usulanMenunggu = $bisaTautan
            ? \App\Models\UsulanPerubahan::menunggu()->where(fn ($q) => $q->where('anggota_jemaat_id', $a->id)->orWhere('kepala_id', $a->id))->count()
            : 0;
        $itemTindakan = 'w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50';
    @endphp

    {{-- KOP HEADER --}}
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-halus p-6 flex flex-col md:flex-row items-center md:items-start gap-6 border-l-8">
        <div class="h-28 w-28 rounded-lg bg-slate-100 border border-slate-300 flex items-center justify-center overflow-hidden shrink-0 shadow-inner">
            @if(isset($anggotaJemaat->foto_profil) && $anggotaJemaat->foto_profil)
                <img src="{{ Storage::url($anggotaJemaat->foto_profil) }}" class="h-full w-full object-cover">
            @else
                <span class="text-4xl text-slate-400 font-semibold">{{ substr($anggotaJemaat->nama_lengkap, 0, 1) }}</span>
            @endif
        </div>
        
        <div class="flex-1 text-center md:text-left">
            <a href="{{ route('admin.anggota-jemaat.index') }}" class="aksi gap-1 mb-1"><i data-lucide="chevron-left" class="w-4 h-4"></i>Indeks Buku</a>
            <h1 class="page-title mb-1">{{ $anggotaJemaat->nama_lengkap }}</h1>
            <div class="flex flex-wrap items-center justify-center md:justify-start gap-2 text-xs font-bold text-slate-600 mb-3">
                <span class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded-lg border border-slate-300 font-mono">No. Induk: {{ $anggotaJemaat->nomor_buku_induk ?? '-' }}</span>
                <span>{{ $anggotaJemaat->jemaat->nama_jemaat ?? 'Tanpa Jemaat' }}</span>
                <span class="text-slate-300">|</span>
                <span>Sektor {{ preg_replace('/^Sektor\s+/i', '', $anggotaJemaat->sektor_pelayanan ?? '') ?: '-' }}</span>
                @if(\App\Support\Akses::boleh('disiplin') && ($disiplinAktif = \App\Models\DisiplinGereja::untukAnggota($anggotaJemaat->id)))
                    <a href="{{ route('admin.disiplin.show', $disiplinAktif) }}" class="badge-bahaya">Disiplin gereja s.d. {{ $disiplinAktif->selesai->translatedFormat('d M Y') }}</a>
                @endif
            </div>
            
            <div class="flex flex-wrap justify-center md:justify-start gap-3">
                @php
                    $statusClass = match($anggotaJemaat->status_keanggotaan) {
                        'Aktif' => 'bg-green-100 border border-green-300 text-green-800',
                        'Meninggal' => 'bg-gray-200 border border-gray-400 text-gray-700',
                        'Pindah' => 'bg-yellow-100 border border-yellow-300 text-yellow-800',
                        'Keluar' => 'bg-orange-100 border border-orange-300 text-orange-800',
                        default => 'bg-red-100 border border-red-300 text-red-800'
                    };
                @endphp
                <span class="px-3 py-1 rounded-lg text-xs font-semibold {{ $statusClass }}">
                    Status: {{ $anggotaJemaat->status_keanggotaan }}{{ $anggotaJemaat->keterangan_status ? ' · '.$anggotaJemaat->keterangan_status : '' }}
                    @if($anggotaJemaat->status_keanggotaan === 'Meninggal' && $anggotaJemaat->tanggal_meninggal)
                        &middot; {{ \Illuminate\Support\Carbon::parse($anggotaJemaat->tanggal_meninggal)->locale('id')->isoFormat('D MMMM Y') }}{{ $anggotaJemaat->tempat_pemakaman ? ', dimakamkan di '.$anggotaJemaat->tempat_pemakaman : '' }}
                    @endif
                </span>
                <span class="px-3 py-1 bg-brand-50 border border-brand-200 text-brand-800 rounded-lg text-xs font-semibold">
                    NIK: {{ $anggotaJemaat->nik ?? '-' }}
                </span>
                @foreach(\App\Support\Nik::masalah($anggotaJemaat->nik, $anggotaJemaat->tanggal_lahir, $anggotaJemaat->jenis_kelamin) as $m)
                    <span class="badge-peringatan" title="Pemeriksaan otomatis susunan NIK">{{ $m }}</span>
                @endforeach
                <span class="px-3 py-1 bg-slate-50 border border-slate-200 text-slate-700 rounded-lg text-xs font-semibold">
                    {{ $anggotaJemaat->jenis_kelamin }}
                </span>
                @if(($anggotaJemaat->kategori_keanggotaan ?? 'Anggota') !== 'Anggota')
                    <span class="badge-emas" title="Tercatat dan dilayani, tidak dihitung dalam jumlah jiwa jemaat">
                        {{ $anggotaJemaat->kategori_keanggotaan }}{{ $anggotaJemaat->kategori_keanggotaan === 'Keluarga Pendeta' && $anggotaJemaat->pendeta ? ' · '.$anggotaJemaat->pendeta->nama_lengkap : '' }}{{ $anggotaJemaat->kategori_keanggotaan === 'Jemaat Tamu' && $anggotaJemaat->keterangan_kategori ? ' · '.$anggotaJemaat->keterangan_kategori : '' }}
                    </span>
                @endif
                {{-- Pekerjaan yang sedang menunggu tetap terlihat, tidak disembunyikan di menu. --}}
                @if($atestasiTerbuka)
                    <a href="{{ route('admin.atestasi.show', $atestasiTerbuka->id) }}" class="badge-peringatan">Atestasi menunggu jemaat tujuan</a>
                @endif
                @if($usulanMenunggu)
                    <a href="{{ route('admin.sensus.antrean') }}" class="badge-peringatan">{{ $usulanMenunggu }} usulan perubahan menunggu verifikasi</a>
                @endif
            </div>
        </div>
        
        <div class="shrink-0 w-full md:w-auto space-y-2">
            @if($waAnggota = \App\Support\Keluarga::nomorWa($anggotaJemaat->telepon))
                <div class="grid grid-cols-2 gap-2 md:hidden">
                    <a href="tel:+{{ $waAnggota }}" class="btn-light">Telepon</a>
                    <a href="https://wa.me/{{ $waAnggota }}" target="_blank" rel="noopener" class="btn-light">WhatsApp</a>
                </div>
            @endif
            <div class="grid grid-flow-col auto-cols-fr md:auto-cols-auto md:justify-end gap-2">
                @can('edit anggota jemaat')
                    <a href="{{ route('admin.anggota-jemaat.edit', $anggotaJemaat->id) }}" class="btn-primary">Modifikasi</a>
                @endcan
                @if($bisaAtestasi || $bisaKtp || $bisaTautan)
                    <x-tindakan>
                        <a href="{{ route('admin.anggota-jemaat.cetak-kk', $anggotaJemaat->id) }}" target="_blank" class="{{ $itemTindakan }}"><i data-lucide="printer" class="w-4 h-4 text-slate-500"></i>Cetak KK</a>
                        @if($bisaKtp)
                            <a href="{{ route('admin.sensus.pindai', ['keluarga' => $anggotaJemaat->id]) }}" class="{{ $itemTindakan }}" title="Foto KK: anggota yang belum tercatat ditambahkan ke keluarga ini"><i data-lucide="users" class="w-4 h-4 text-slate-500"></i>Lengkapi keluarga (pindai KK)</a>
                            <a href="{{ route('admin.sensus.ktp', ['keluarga' => $anggotaJemaat->id]) }}" class="{{ $itemTindakan }}" title="Foto KTP orang lain di rumah ini, lalu ditambahkan ke keluarga ini"><i data-lucide="user-plus" class="w-4 h-4 text-slate-500"></i>Tambah anggota (pindai KTP)</a>
                            <a href="{{ route('admin.sensus.ktp', ['anggota' => $anggotaJemaat->id]) }}" class="{{ $itemTindakan }}" title="Foto KTP: data pribadi & keluarga diperbarui otomatis"><i data-lucide="id-card" class="w-4 h-4 text-slate-500"></i>Pindai KTP</a>
                        @endif
                        @if($bisaTautan)
                            <form method="POST" action="{{ route('admin.sensus.tautan', $anggotaJemaat->id) }}">@csrf
                                <button class="{{ $itemTindakan }}" title="Kirim link pembaruan data keluarga lewat WhatsApp"><i data-lucide="link" class="w-4 h-4 text-slate-500"></i>Link pembaruan data</button>
                            </form>
                        @endif
                        @if($bisaKepala)
                            <form method="POST" action="{{ route('admin.sensus.kepala') }}">@csrf
                                <input type="hidden" name="anggota_id" value="{{ $anggotaJemaat->id }}">
                                <button class="{{ $itemTindakan }}" title="Keluarga ini belum punya kepala keluarga yang aktif"><i data-lucide="user-check" class="w-4 h-4 text-slate-500"></i>Jadikan kepala keluarga</button>
                            </form>
                        @endif
                        @if($bisaAtestasi)
                            <a href="{{ route('admin.atestasi.create', ['anggota' => $anggotaJemaat->id]) }}" class="{{ $itemTindakan }}"><i data-lucide="arrow-left-right" class="w-4 h-4 text-slate-500"></i>Atestasi</a>
                        @endif
                    </x-tindakan>
                @else
                    <a href="{{ route('admin.anggota-jemaat.cetak-kk', $anggotaJemaat->id) }}" target="_blank" class="btn-light">Cetak KK</a>
                @endif
            </div>
            @if(session('tautan'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-2 text-xs">
                    <p class="font-semibold text-green-800 mb-1.5">Link siap dikirim</p>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ session('tautan')['wa'] }}" target="_blank" rel="noopener" class="btn-primary btn-sm justify-center">Buka WhatsApp</a>
                        <button type="button" class="btn-light btn-sm justify-center" onclick="navigator.clipboard.writeText(@js(session('tautan')['pesan'])); this.innerText='Tersalin ✓'">Salin pesan</button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- MENU TAB FORMAL --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden">
        <div class="flex border-b border-slate-200 bg-slate-50 overflow-x-auto">
            <button @click="activeTab = 'profil'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'profil', 'text-slate-600 hover:text-slate-900': activeTab !== 'profil'}" class="px-6 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                1. Biodata Sipil
            </button>
            <button @click="activeTab = 'gerejawi'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'gerejawi', 'text-slate-600 hover:text-slate-900': activeTab !== 'gerejawi'}" class="px-6 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                2. Baptis, Sidi &amp; Nikah
            </button>
            <button @click="activeTab = 'renstra'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'renstra', 'text-slate-600 hover:text-slate-900': activeTab !== 'renstra'}" class="px-6 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                3. Analisis Renstra
            </button>
            <button @click="activeTab = 'riwayat'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'riwayat', 'text-slate-600 hover:text-slate-900': activeTab !== 'riwayat'}" class="px-6 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap order-last">
                5. Riwayat Perubahan
            </button>
            <button @click="activeTab = 'keluarga'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'keluarga', 'text-slate-600 hover:text-slate-900': activeTab !== 'keluarga'}" class="px-6 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                4. Pohon Silsilah (KK)
            </button>
        </div>

        <div class="p-8 min-h-[350px]">
            
            {{-- TAB 1: BIODATA SIPIL --}}
            <div x-show="activeTab === 'profil'" x-cloak>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-8">
                    <div>
                        <h4 class="card-title border-b border-slate-300 pb-2 mb-4">Informasi Pribadi</h4>
                        <table class="w-full text-sm text-slate-700">
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Tempat Kelahiran</td><td class="py-2.5 font-bold text-slate-900">{{ $anggotaJemaat->tempat_lahir ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Tanggal Kelahiran</td><td class="py-2.5 font-bold text-slate-900">{{ $anggotaJemaat->tanggal_lahir ? \Carbon\Carbon::parse($anggotaJemaat->tanggal_lahir)->isoFormat('D MMMM Y') : '-' }} <span class="text-xs text-slate-400 normal-case">({{ $anggotaJemaat->tanggal_lahir ? \Carbon\Carbon::parse($anggotaJemaat->tanggal_lahir)->age . ' Tahun' : '' }})</span></td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Golongan Darah</td><td class="py-2.5 font-bold text-red-600">{{ $anggotaJemaat->golongan_darah ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Status Disabilitas</td><td class="py-2.5 font-bold text-slate-900">{{ $anggotaJemaat->disabilitas ?? 'Tidak Ada' }}</td></tr>
                            
                            {{-- FIX: TAMBAHAN PENDIDIKAN TERAKHIR --}}
                            <tr><td class="py-2.5 font-bold w-1/3 text-xs">Pendidikan Terakhir</td><td class="py-2.5 font-bold text-slate-900">{{ $anggotaJemaat->pendidikan_terakhir ?? '-' }}</td></tr>

                        </table>
                    </div>
                    <div>
                        <h4 class="card-title border-b border-slate-300 pb-2 mb-4">Kontak & Domisili</h4>
                        <table class="w-full text-sm text-slate-700">
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/3 text-xs">Nomor HP/Telepon</td><td class="py-2.5 font-mono text-sm font-medium text-slate-900">{{ $anggotaJemaat->telepon ?? '-' }}</td></tr>
                            <tr><td class="py-2.5 font-bold w-1/3 text-xs align-top">Alamat Tinggal</td><td class="py-2.5 bg-slate-50 p-3 rounded-lg border border-slate-200 text-xs leading-relaxed">{{ $anggotaJemaat->alamat_lengkap ?? '-' }}</td></tr>
                        </table>
                    </div>
                </div>
            </div>

            {{-- TAB 2: ARSIP SAKRAMEN --}}
            <div x-show="activeTab === 'gerejawi'" x-cloak>
                @php
                    $bolehSakramen = \App\Support\Akses::boleh('sakramen');
                    $ubahSakramen = \App\Support\Akses::bolehUbah('sakramen');
                    $nikah = $anggotaJemaat->dataPernikahan;
                    $kartu = [
                        ['Baptisan', 'baptis', $anggotaJemaat->dataBaptis, 'tanggal_baptis', 'tempat_baptis'],
                        ['Sidi', 'sidi', $anggotaJemaat->dataSidi, 'tanggal_sidi', 'tempat_sidi'],
                    ];
                @endphp
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach($kartu as [$judul, $kunci, $catatan, $kolTanggal, $kolTempat])
                        <div class="card card-body">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-sm font-semibold text-slate-900">{{ $judul }}</p>
                                @if($catatan?->data_lama)<span class="badge-emas">Data lama</span>@endif
                            </div>
                            @if($catatan)
                                <p class="mt-3 text-lg font-semibold text-slate-900">{{ $catatan->{$kolTanggal}?->translatedFormat('d F Y') }}</p>
                                <p class="text-sm text-slate-500">{{ $catatan->{$kolTempat} ?: 'Tempat belum dicatat' }}</p>
                                @if($catatan->{'no_akta_'.$kunci})<p class="mt-1 text-xs font-mono text-slate-400">{{ $catatan->{'no_akta_'.$kunci} }}</p>@endif
                                @if($bolehSakramen)
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        <a href="{{ route('admin.sakramen.'.$kunci.'.cetak', $catatan->id) }}" target="_blank" class="btn-light btn-sm">{{ $catatan->tanpa_akta ? 'Surat keterangan' : 'Cetak surat' }}</a>
                                        @if($catatan->tanpa_akta && $ubahSakramen)
                                            <a href="{{ route('admin.sakramen.'.$kunci.'.edit', $catatan->id) }}" class="btn-ghost btn-sm">Lengkapi</a>
                                        @endif
                                    </div>
                                @endif
                            @else
                                <p class="mt-3 text-sm text-slate-400">Belum tercatat</p>
                                @if($ubahSakramen)
                                    @if($kunci === 'sidi' && ! $anggotaJemaat->dataBaptis)
                                        <p class="mt-4 text-xs text-slate-500">Catat baptisan terlebih dahulu, atau <a href="{{ route('admin.sakramen.sidi.create', ['anggota' => $anggotaJemaat->id, 'lama' => 1]) }}" class="text-brand-700 hover:underline">catat sebagai data lama</a>.</p>
                                    @else
                                        <div class="mt-4 flex flex-wrap gap-2">
                                            <a href="{{ route('admin.sakramen.'.$kunci.'.create', ['anggota' => $anggotaJemaat->id]) }}" class="btn-primary btn-sm">Catat {{ strtolower($judul) }}</a>
                                            <a href="{{ route('admin.sakramen.'.$kunci.'.create', ['anggota' => $anggotaJemaat->id, 'lama' => 1]) }}" class="btn-ghost btn-sm">Data lama</a>
                                        </div>
                                    @endif
                                @endif
                            @endif
                        </div>
                    @endforeach

                    <div class="card card-body">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-900">Pernikahan</p>
                            @if($nikah?->data_lama)<span class="badge-emas">Data lama</span>@endif
                        </div>
                        <p class="mt-3 text-lg font-semibold text-slate-900">{{ $anggotaJemaat->status_pernikahan ?: '-' }}</p>
                        @if($nikah)
                            <p class="text-sm text-slate-500">{{ $nikah->tanggal_nikah?->translatedFormat('d F Y') }}{{ $nikah->tempat_nikah ? ' · '.$nikah->tempat_nikah : '' }}</p>
                            @if($bolehSakramen)
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <a href="{{ route('admin.sakramen.nikah.cetak', $nikah->id) }}" target="_blank" class="btn-light btn-sm">{{ $nikah->tanpa_akta ? 'Surat keterangan' : 'Cetak surat' }}</a>
                                    @if($nikah->tanpa_akta && $ubahSakramen)
                                        <a href="{{ route('admin.sakramen.nikah.edit', $nikah->id) }}" class="btn-ghost btn-sm">Lengkapi</a>
                                    @endif
                                </div>
                            @endif
                        @elseif($ubahSakramen && $anggotaJemaat->status_pernikahan === 'Menikah')
                            <p class="text-sm text-slate-500">Belum ada catatan nikah.</p>
                            <a href="{{ route('admin.sakramen.nikah.create', ['anggota' => $anggotaJemaat->id, 'lama' => 1]) }}" class="btn-light btn-sm mt-4">Catat data lama</a>
                        @elseif($ubahSakramen && in_array($anggotaJemaat->status_pernikahan, ['Belum Menikah', 'Cerai Mati', 'Cerai Hidup', null, ''], true))
                            <a href="{{ route('admin.sakramen.nikah.create', ['anggota' => $anggotaJemaat->id]) }}" class="btn-light btn-sm mt-4">Catat pernikahan</a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- TAB 3: ANALISIS RENSTRA --}}
            <div x-show="activeTab === 'renstra'" x-cloak>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-8">
                    <div>
                        <h4 class="card-title border-b border-slate-300 pb-2 mb-4">Indikator Kesejahteraan Domestik</h4>
                        <table class="w-full text-sm text-slate-700">
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/2 text-xs">Profesi Utama</td><td class="py-2.5 font-bold text-slate-900">{{ $anggotaJemaat->pekerjaan_utama ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/2 text-xs">Legalitas Hak Tinggal</td><td class="py-2.5 font-bold text-slate-900">{{ $anggotaJemaat->status_kepemilikan_rumah ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/2 text-xs">Kondisi Bangunan</td><td class="py-2.5 font-bold text-slate-900">{{ $anggotaJemaat->kondisi_rumah ?? '-' }}</td></tr>
                            <tr><td class="py-2.5 font-bold w-1/2 text-xs">Estimasi Pengeluaran</td><td class="py-2.5 font-bold text-slate-900">{{ $anggotaJemaat->rentang_pengeluaran ?? '-' }}</td></tr>
                        </table>
                    </div>
                    <div>
                        <h4 class="card-title border-b border-slate-300 pb-2 mb-4">Indeks Kapabilitas Digital & Ekonomi</h4>
                        <table class="w-full text-sm text-slate-700 mb-6">
                            <tr class="border-b border-slate-50"><td class="py-2.5 font-bold w-1/2 text-xs">Kepemilikan Smartphone</td><td class="py-2.5 font-bold {{ $anggotaJemaat->punya_smartphone ? 'text-green-700' : 'text-red-700' }}">{{ $anggotaJemaat->punya_smartphone ? 'TERSEDIA' : 'TIDAK TERSEDIA' }}</td></tr>
                            <tr><td class="py-2.5 font-bold w-1/2 text-xs">Akses Jaringan Internet</td><td class="py-2.5 font-bold {{ $anggotaJemaat->akses_internet ? 'text-green-700' : 'text-red-700' }}">{{ $anggotaJemaat->akses_internet ? 'MEMADAI' : 'BLANK SPOT' }}</td></tr>
                        </table>
                        <div>
                            <span class="block text-xs font-bold text-slate-400 mb-2">Aset Ekonomi Produktif</span>
                            <div class="bg-slate-50 border border-slate-200 p-3 rounded-lg text-xs font-bold text-slate-800 leading-relaxed">
                                {{ $anggotaJemaat->aset_ekonomi ?? 'TIDAK ADA DATA POTENSI' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 4: SILSILAH KK --}}
            <div x-show="activeTab === 'keluarga'" x-cloak>
                <div class="flex flex-col items-center mb-10 bg-slate-50 border border-slate-200 rounded-lg p-6">
                    <h4 class="text-xs font-semibold text-slate-400 mb-6 border-b border-slate-300 pb-2 w-full text-center">Tautan Data Biologis Induk</h4>
                    <div class="flex gap-4 md:gap-10 w-full max-w-lg justify-center">
                        {{-- Ayah --}}
                        <div class="flex-1 text-center p-4 rounded-2xl bg-white border border-slate-200/80 shadow-halus">
                            <p class="text-xs text-slate-500 font-bold mb-2">Ayah</p>
                            @if($anggotaJemaat->ayah_id)
                                <a href="{{ route('admin.anggota-jemaat.show', $anggotaJemaat->ayah_id) }}" class="text-xs font-semibold text-brand-800 hover:underline">{{ $anggotaJemaat->ayah->nama_lengkap }}</a>
                            @else
                                <span class="text-xs font-bold text-slate-600">{{ $anggotaJemaat->nama_ayah ?: 'TIDAK ADA DATA' }}</span>
                            @endif
                        </div>
                        {{-- Ibu --}}
                        <div class="flex-1 text-center p-4 rounded-2xl bg-white border border-slate-200/80 shadow-halus">
                            <p class="text-xs text-slate-500 font-bold mb-2">Ibu</p>
                            @if($anggotaJemaat->ibu_id)
                                <a href="{{ route('admin.anggota-jemaat.show', $anggotaJemaat->ibu_id) }}" class="text-xs font-semibold text-pink-800 hover:underline">{{ $anggotaJemaat->ibu->nama_lengkap }}</a>
                            @else
                                <span class="text-xs font-bold text-slate-600">{{ $anggotaJemaat->nama_ibu ?: 'TIDAK ADA DATA' }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="border-slate-800 pt-6">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="card-title">Register Kartu Keluarga</h4>
                        @if($anggotaJemaat->kode_keluarga_internal)
                            <span class="text-xs font-mono font-bold bg-slate-100 border border-slate-300 px-3 py-1 rounded-lg shadow-sm">KK JEMAAT: {{ $anggotaJemaat->kode_keluarga_internal }}</span>
                        @endif
                        @if($anggotaJemaat->nomor_kk)
                            <span class="text-xs font-mono font-bold bg-slate-100 border border-slate-300 px-3 py-1 rounded-lg shadow-sm">NO. KK: {{ $anggotaJemaat->nomor_kk }}</span>
                        @endif
                    </div>

                    <div class="overflow-x-auto border border-slate-300 rounded-lg shadow-sm">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-300 text-[13px] text-slate-700 font-semibold">
                                    <th class="px-5 py-2.5">Nama Anggota Keluarga</th>
                                    <th class="px-5 py-2.5 text-left">Kedudukan (Status)</th>
                                    <th class="px-5 py-2.5 text-left">Usia</th>
                                </tr>
                            </thead>
                            <tbody class="text-sm divide-y divide-slate-200">
                                @forelse($anggotaKeluargaLain as $keluarga)
                                <tr class="hover:bg-slate-50 transition {{ $keluarga->id == $anggotaJemaat->id ? 'bg-brand-50 ' : '' }}">
                                    <td class="px-5 py-2.5 font-bold text-xs">
                                        <a href="{{ route('admin.anggota-jemaat.show', $keluarga->id) }}" class="hover:text-brand-800 text-slate-900 transition">{{ $keluarga->nama_lengkap }}</a>
                                        @if($keluarga->id == $anggotaJemaat->id) <span class="text-xs ml-2 bg-brand-800 text-white px-1.5 py-0.5 rounded-lg font-medium">Buku Ini</span> @endif
                                    </td>
                                    <td class="px-5 py-2.5 text-left">
                                        <span class="text-xs font-bold text-slate-600 bg-slate-100 border border-slate-300 px-2 py-0.5 rounded-lg">{{ $keluarga->status_dalam_keluarga }}</span>
                                        @if($keluarga->status_keanggotaan !== 'Aktif')<span class="ml-1 text-xs text-slate-500">{{ $keluarga->keterangan_status ?: $keluarga->status_keanggotaan }}</span>@endif
                                    </td>
                                    <td class="px-5 py-2.5 text-left font-mono font-bold text-slate-700 text-xs">
                                        {{ $keluarga->tanggal_lahir ? \Carbon\Carbon::parse($keluarga->tanggal_lahir)->age . ' tahun' : '-' }}
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="px-5 py-8 text-center text-xs text-slate-400 font-bold">Belum ada tautan anggota keluarga lain.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- TAB 5: RIWAYAT PERUBAHAN --}}
            <div x-show="activeTab === 'riwayat'" x-cloak>
                @if($riwayat->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada riwayat perubahan. Riwayat dicatat sejak fitur ini aktif.</p>
                @else
                    <ol class="space-y-4">
                        @foreach($riwayat as $r)
                            <li class="border-l-2 border-slate-200 pl-4">
                                <p class="text-xs text-slate-500">{{ $r->created_at?->locale('id')->isoFormat('D MMM Y, HH:mm') }} &middot; {{ $r->user->name ?? 'Sistem' }} &middot; <span class="font-semibold text-slate-700">{{ ucfirst($r->aksi) }}</span></p>
                                @if($r->perubahan)
                                    <ul class="mt-1 text-sm text-slate-700 space-y-0.5">
                                        @foreach($r->perubahan as $kolom => $nilai)
                                            <li><span class="text-slate-500">{{ \App\Models\RiwayatAnggota::label($kolom) }}:</span> <span class="line-through text-slate-400">{{ $nilai[0] ?? 'kosong' }}</span> &rarr; <span class="font-medium">{{ $nilai[1] ?? 'kosong' }}</span></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection

@if(\App\Support\Aplikasi::modeInti())
    @push('scripts')
    <script>
        // Beranda aplikasi menampilkan 5 anggota terakhir yang dibuka di perangkat ini (dihapus saat keluar akun).
        (function () {
            const k = 'anggota-terakhir:' + window.PENGGUNA;
            const ini = @js(['id' => $anggotaJemaat->id, 'nama' => $anggotaJemaat->nama_lengkap, 'ket' => $anggotaJemaat->sektor_pelayanan ?? '', 'url' => route('admin.anggota-jemaat.show', $anggotaJemaat->id)]);
            try { localStorage.setItem(k, JSON.stringify([ini, ...JSON.parse(localStorage.getItem(k) || '[]').filter(a => a.id !== ini.id)].slice(0, 5))); } catch (e) { /* penyimpanan ditutup */ }
        })();
    </script>
    @endpush
@endif
