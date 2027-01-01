@extends('layouts.app')

@section('title', 'Arsip Induk Personel')

@section('content')
<div class="max-w-6xl mx-auto" x-data="{ activeTab: 'profil' }">

    {{-- HEADER PROFILE --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus p-6 flex flex-col md:flex-row items-center md:items-start gap-6 mb-6">
        <div class="flex-shrink-0">
            <div class="h-32 w-32 rounded-lg border-4 border-slate-100 overflow-hidden shadow-inner bg-slate-200 flex items-center justify-center">
                @if($pegawai->foto_diri)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($pegawai->foto_diri) }}" class="h-full w-full object-cover">
                @else
                    <span class="text-sm text-slate-500">Tanpa foto</span>
                @endif
            </div>
        </div>
        <div class="flex-grow text-center md:text-left">
            <h1 class="page-title">{{ $pegawai->gelar_depan }} {{ $pegawai->nama_lengkap }} {{ $pegawai->gelar_belakang }}</h1>
            <p class="text-xs font-mono font-bold text-slate-600 mt-1">NIPG: {{ $pegawai->nipg ?? '-' }}</p>
            
            <div class="flex flex-wrap justify-center md:justify-start gap-2 mt-4">
                <span class="px-3 py-1 bg-brand-800 text-white rounded-lg text-xs font-bold">{{ $pegawai->jenis_pegawai }}</span>
                @if($pegawai->status_aktif == 'Aktif')
                    <span class="px-3 py-1 bg-green-100 border border-green-300 text-green-800 rounded-lg text-xs font-bold">Berstatus Aktif</span>
                @else
                    <span class="px-3 py-1 bg-red-100 border border-red-300 text-red-800 rounded-lg text-xs font-bold">{{ $pegawai->status_aktif }}</span>
                @endif
                @if(\App\Support\Akses::boleh('disiplin') && \App\Support\Wilayah::level() !== 'jemaat' && ($disiplinAktif = \App\Models\DisiplinGereja::untukPegawai($pegawai->id)))
                    <a href="{{ route('admin.disiplin.show', $disiplinAktif) }}" class="badge-bahaya" title="PK 1 Pasal 6 ayat 2d">Disiplin: {{ $disiplinAktif->label }} s.d. {{ $disiplinAktif->selesai->translatedFormat('d M Y') }}</a>
                @endif
            </div>

            <div class="mt-4 flex flex-wrap justify-center md:justify-start gap-4 text-xs font-bold text-slate-600">
                <span>{{ $pegawai->jemaat ? 'Bertugas di '.$pegawai->jemaat->nama_jemaat : ($pegawai->belumDitempatkan() ? 'Penempatan belum dicatat' : 'Tanpa Jemaat') }}</span>
                @if($pegawai->jemaat_ibadah_id)<span>Beribadah di {{ $pegawai->jemaatIbadah->nama_jemaat ?? '-' }}</span>@endif
                <span>{{ $pegawai->klasis->nama_klasis ?? 'Pusat Sinode' }}</span>
            </div>
            @if($jabatanBagan->isNotEmpty())
                <p class="mt-2 text-sm text-slate-700">{{ $jabatanBagan->map(fn ($s) => trim($s->sebutan().' '.($s->jemaat->nama_jemaat ?? $s->klasis->nama_klasis ?? '')))->implode('; ') }}</p>
            @endif
        </div>
        <div class="flex-shrink-0 flex flex-wrap items-center gap-2">
            @if($bisaKelola)
            <a href="{{ route('admin.kepegawaian.pegawai.edit', $pegawai->id) }}" class="btn-light">
                Ubah Data
            </a>
            @endif
            <a href="{{ route('admin.kepegawaian.pegawai.print', $pegawai->id) }}" target="_blank" class="btn-primary">
                Cetak Berkas
            </a>
            <a href="{{ route('admin.kepegawaian.pegawai.index') }}" class="aksi">
                Kembali
            </a>
        </div>
    </div>

    @if($skMenunggu)
        <div class="alert alert-info">
            <div>SK {{ $skMenunggu->nomor_sk }} menunggu berlaku: {{ $skMenunggu->labelJenis() }}, {{ $skMenunggu->penempatanTujuan() }}, mulai {{ $skMenunggu->tanggal_efektif->translatedFormat('d F Y') }}.
                @if($bisaKelola)<a href="{{ route('admin.mutasi.show', $skMenunggu->id) }}" class="font-semibold underline">Lihat SK</a>@endif</div>
        </div>
    @endif

    {{-- SIRKULASI (Peraturan Pokok No. 4 Pasal 7, 10, 11) --}}
    @php $sirk = \App\Support\Sirkulasi::analisa($pegawai); $usulanTerbuka = \App\Support\Sirkulasi::siap() ? $pegawai->usulanMutasi()->terbuka()->first() : null; @endphp
    @if(! $pegawai->sudahNonaktif())
        <div class="card card-body mb-6 flex flex-wrap items-center gap-x-8 gap-y-3 text-sm">
            <div><div class="text-xs text-slate-500">Di penempatan sekarang sejak</div><div class="font-semibold">{{ $sirk->sejak?->format('d/m/Y') ?? '-' }} · {{ \App\Support\Sirkulasi::masa($sirk->bulan) }}</div></div>
            <div><div class="text-xs text-slate-500">Usia · batas pensiun</div><div class="font-semibold">{{ $sirk->usia ?? '-' }} th · {{ $sirk->tanggal_pensiun?->format('d/m/Y') ?? '-' }}</div></div>
            <div class="flex-1 min-w-[14rem]"><span class="badge {{ \App\Support\Sirkulasi::badge($sirk->warna) }}">{{ $sirk->label }}</span> <span class="text-xs text-slate-500">{{ $sirk->saran }}</span></div>
            @if($usulanTerbuka)
                <span class="text-xs text-amber-700">Usulan mutasi ke {{ $usulanTerbuka->tujuanTeks() }} menunggu keputusan MPS.</span>
            @elseif(! $skMenunggu && $sirk->boleh_mutasi && \App\Support\Sirkulasi::siap() && \App\Support\Akses::boleh('mutasi_usul') && $sirk->kode !== 'non_organik')
                <a href="{{ route('admin.kepegawaian.usulan.create', $pegawai->id) }}" class="btn-sm {{ $sirk->reguler ? 'btn-primary' : 'btn-light' }}">Usulkan mutasi</a>
            @endif
        </div>
    @endif

    {{-- MENU TAB FORMAL --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-halus overflow-hidden mb-10">
        <div class="flex border-b border-slate-200 bg-slate-50 overflow-x-auto">
            <button @click="activeTab = 'profil'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'profil', 'text-slate-600 hover:text-slate-900': activeTab !== 'profil'}" class="px-5 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                1. Data Pribadi
            </button>
            <button @click="activeTab = 'sk'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'sk', 'text-slate-600 hover:text-slate-900': activeTab !== 'sk'}" class="px-5 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                2. Kepangkatan (SK)
            </button>
            <button @click="activeTab = 'pendidikan'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'pendidikan', 'text-slate-600 hover:text-slate-900': activeTab !== 'pendidikan'}" class="px-5 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                3. Riwayat Studi
            </button>
            <button @click="activeTab = 'keluarga'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'keluarga', 'text-slate-600 hover:text-slate-900': activeTab !== 'keluarga'}" class="px-5 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                4. Data Keluarga
            </button>
            <button @click="activeTab = 'mutasi'" :class="{'border-b border-slate-200 text-brand-800 bg-white': activeTab === 'mutasi', 'text-slate-600 hover:text-slate-900': activeTab !== 'mutasi'}" class="px-5 py-4 text-xs font-bold focus:outline-none transition whitespace-nowrap">
                5. Riwayat Mutasi
            </button>
        </div>

        <div class="p-8">
            {{-- TAB 1: PROFIL --}}
            <div x-show="activeTab === 'profil'">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
                    <div>
                        <h4 class="card-title border-b border-slate-300 pb-2 mb-4">Informasi Kelahiran & Sipil</h4>
                        <table class="w-full text-sm text-slate-700">
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold w-1/3 text-xs">Tempat, Tgl Lahir</td><td class="py-2">{{ $pegawai->tempat_lahir ?? '-' }}, {{ $pegawai->tanggal_lahir ? \Carbon\Carbon::parse($pegawai->tanggal_lahir)->translatedFormat('d M Y') : '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold w-1/3 text-xs">Jenis Kelamin</td><td class="py-2">{{ $pegawai->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold w-1/3 text-xs">Golongan Darah</td><td class="py-2 font-bold text-red-600">{{ $pegawai->golongan_darah ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold w-1/3 text-xs">Status Sipil</td><td class="py-2">{{ $pegawai->status_pernikahan ?? '-' }}</td></tr>
                            <tr><td class="py-2 font-bold w-1/3 text-xs">NIK KTP Nasional</td><td class="py-2 font-mono text-xs">{{ $pegawai->nik_ktp ?? '-' }}</td></tr>
                        </table>
                    </div>
                    <div>
                        <h4 class="card-title border-b border-slate-300 pb-2 mb-4">Informasi Kontak & Kedinasan</h4>
                        <table class="w-full text-sm text-slate-700">
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold w-1/3 text-xs">Alamat Saat Ini</td><td class="py-2">{{ $pegawai->alamat_domisili ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold w-1/3 text-xs">Ponsel / WhatsApp</td><td class="py-2 font-mono text-xs">{{ $pegawai->no_hp ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold w-1/3 text-xs">Surat Elektronik</td><td class="py-2">{{ $pegawai->email ?? '-' }}</td></tr>
                            @if($pegawai->jenis_pegawai == 'Pendeta')
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold w-1/3 text-xs text-brand-800">Tahbisan</td><td class="py-2 font-bold">{{ $pegawai->tanggal_tahbisan ? \Carbon\Carbon::parse($pegawai->tanggal_tahbisan)->translatedFormat('d F Y') : '-' }}{{ $pegawai->tempat_tahbisan ? ', '.$pegawai->tempat_tahbisan : '' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold w-1/3 text-xs">No. SK Kependetaan</td><td class="py-2 font-mono text-xs">{{ $pegawai->nomor_sk_kependetaan ?? '-' }}</td></tr>
                            <tr><td class="py-2 font-bold w-1/3 text-xs">Pendidikan Teologi</td><td class="py-2">{{ $pegawai->pendidikan_teologi_terakhir ?? '-' }}{{ $pegawai->institusi_pendidikan_teologi ? ' — '.$pegawai->institusi_pendidikan_teologi : '' }}</td></tr>
                            @endif
                        </table>
                    </div>
                    <div class="md:col-span-2">
                        <h4 class="card-title border-b border-slate-300 pb-2 mb-4">Administrasi Kepegawaian</h4>
                        <table class="w-full text-sm text-slate-700">
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold w-1/4 text-xs">Status Kepegawaian</td><td class="py-2">{{ $pegawai->status_kepegawaian ?? '-' }}</td><td class="py-2 font-bold w-1/4 text-xs">Golongan / Jabatan menurut SK</td><td class="py-2">{{ $pegawai->golongan_terakhir ?? '-' }} / {{ $pegawai->jabatan_terakhir ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold text-xs">Jabatan di Struktur Organisasi</td><td class="py-2" colspan="3">{{ $jabatanBagan->map(fn ($s) => trim($s->sebutan().' '.($s->jemaat->nama_jemaat ?? $s->klasis->nama_klasis ?? '')).($s->periode ? ' ('.$s->periode.')' : ''))->implode('; ') ?: '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold text-xs">TMT Pegawai</td><td class="py-2">{{ $pegawai->tmt_pegawai?->translatedFormat('d M Y') ?? '-' }}</td><td class="py-2 font-bold text-xs">Estimasi Pensiun</td><td class="py-2">{{ $pegawai->tanggal_pensiun?->translatedFormat('d M Y') ?? '-' }}</td></tr>
                            <tr class="border-b border-slate-50"><td class="py-2 font-bold text-xs">NPWP</td><td class="py-2 font-mono text-xs">{{ $pegawai->npwp ?? '-' }}</td><td class="py-2 font-bold text-xs">BPJS Kes. / TK</td><td class="py-2 font-mono text-xs">{{ $pegawai->no_bpjs_kesehatan ?? '-' }} / {{ $pegawai->no_bpjs_ketenagakerjaan ?? '-' }}</td></tr>
                            @if($pegawai->catatan_khusus)
                            <tr><td class="py-2 font-bold text-xs align-top">Catatan Khusus</td><td class="py-2 whitespace-pre-line" colspan="3">{{ $pegawai->catatan_khusus }}</td></tr>
                            @endif
                        </table>
                    </div>
                </div>
            </div>

            {{-- TAB 2: SK --}}
            <div x-show="activeTab === 'sk'" x-cloak>
                <div class="flex justify-between items-center mb-6 border-b border-slate-200 pb-4">
                    <h4 class="card-title">Kepangkatan & Jabatan</h4>
                    @if($bisaKelola)<button onclick="toggleModal('modalSK')" class="btn-primary">Tambah SK</button>@endif
                </div>
                <div class="border-l-2 border-slate-200 pl-6 space-y-6">
                    @forelse($pegawai->riwayatSk ?? [] as $sk)
                    <div class="relative group">
                        <div class="absolute -left-[33px] top-1 h-4 w-4 rounded-full bg-brand-800 border-4 border-white"></div>
                        
                        <div class="flex justify-between items-start">
                            <div>
                                <div class="mb-1 text-xs font-bold text-slate-400">TMT: {{ \Carbon\Carbon::parse($sk->tmt_sk)->translatedFormat('d M Y') }}</div>
                                <h3 class="text-sm font-semibold text-slate-800">{{ $sk->jenis_sk }}</h3>
                                <p class="text-xs font-mono text-slate-500 mt-1">No Register SK: {{ $sk->nomor_sk }}{{ $sk->tanggal_sk ? ' · tgl '.$sk->tanggal_sk->format('d/m/Y') : '' }}</p>
                                @if($sk->file_sk)<a href="{{ \Illuminate\Support\Facades\Storage::url($sk->file_sk) }}" target="_blank" class="text-xs text-brand-700 hover:underline">Lihat berkas SK</a>@endif
                            </div>
                            @if($bisaKelola)
                            <form action="{{ route('admin.kepegawaian.sk.destroy', $sk->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat SK ini?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="aksi-hapus">Hapus</button>
                            </form>
                            @endif
                        </div>

                        <div class="mt-3 text-xs bg-slate-50 p-4 rounded-lg border border-slate-200 flex flex-col md:flex-row gap-6">
                            <div><span class="block text-xs font-bold text-slate-400 mb-1">Ditetapkan Sebagai</span> <span class="font-bold text-slate-900">{{ $sk->jabatan_baru ?? '-' }}</span></div>
                            <div><span class="block text-xs font-bold text-slate-400 mb-1">Golongan Ruang</span> <span class="font-bold text-slate-900">{{ $sk->golongan_baru ?? '-' }}</span></div>
                        </div>
                    </div>
                    @empty
                    <p class="text-slate-400 text-xs font-bold">Catatan historis kepangkatan belum terekam di Pangkalan Data.</p>
                    @endforelse
                </div>
            </div>

            {{-- TAB 3: PENDIDIKAN --}}
            <div x-show="activeTab === 'pendidikan'" x-cloak>
                <div class="flex justify-between items-center mb-6 border-b border-slate-200 pb-4">
                    <h4 class="card-title">Latar Belakang Studi</h4>
                    @if($bisaKelola)<button onclick="toggleModal('modalPendidikan')" class="btn-primary">Tambah Pendidikan</button>@endif
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-300 text-[13px] text-slate-700 font-semibold">
                                <th class="px-4 py-2.5">Tingkat</th>
                                <th class="px-4 py-2.5">Nama Institusi / Universitas</th>
                                <th class="px-4 py-2.5">Fakultas / Program Studi</th>
                                <th class="px-4 py-2.5 text-left">Lulus</th>
                                <th class="px-4 py-2.5 text-left">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-200">
                            @forelse($pegawai->pendidikan as $pend)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-bold text-slate-800">{{ $pend->jenjang }}</td>
                                <td class="px-4 py-2.5 text-slate-700 font-bold text-xs">
                                    {{ $pend->nama_institusi }}{{ $pend->gelar_akademis ? ' ('.$pend->gelar_akademis.')' : '' }}
                                    @if($pend->file_ijazah)<a href="{{ \Illuminate\Support\Facades\Storage::url($pend->file_ijazah) }}" target="_blank" class="block font-normal text-brand-700 hover:underline">Lihat ijazah</a>@endif
                                </td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $pend->jurusan ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-left font-mono font-bold">{{ $pend->tahun_lulus }}</td>
                                <td class="px-4 py-2.5 text-left">
                                    @if($bisaKelola)<form action="{{ route('admin.kepegawaian.pendidikan.destroy', $pend->id) }}" method="POST" onsubmit="return confirm('Hapus data pendidikan ini?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="aksi-hapus">Hapus</button>
                                    </form>@endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500 text-xs">Data riwayat pendidikan belum dimasukkan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- TAB 4: KELUARGA --}}
            <div x-show="activeTab === 'keluarga'" x-cloak>
                <div class="flex justify-between items-center mb-6 border-b border-slate-200 pb-4">
                    <h4 class="card-title">Tanggungan Keluarga</h4>
                    @if($bisaKelola)<button onclick="toggleModal('modalKeluarga')" class="btn-primary">Tambah Tanggungan</button>@endif
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-300 text-[13px] text-slate-700 font-semibold">
                                <th class="px-4 py-2.5">Nama Anggota Keluarga</th>
                                <th class="px-4 py-2.5">Hubungan</th>
                                <th class="px-4 py-2.5">Tempat, Tgl Lahir</th>
                                <th class="px-4 py-2.5">Pekerjaan</th>
                                <th class="px-4 py-2.5 text-left">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-200">
                            @forelse($pegawai->keluarga ?? [] as $kel)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-bold text-slate-800 text-xs">
                                    {{ $kel->nama_lengkap }}
                                    @if($kel->status_tunjangan)
                                        <span class="ml-2 inline-block bg-green-100 text-green-800 text-xs px-1.5 py-0.5 rounded-lg border border-green-300" title="Masuk Dalam Tanggungan">Tertanggung</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="bg-brand-50 text-brand-800 border border-brand-200 px-2 py-0.5 rounded-lg text-xs font-bold">{{ $kel->hubungan }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">{{ $kel->tempat_lahir ?? '-' }}, {{ $kel->tanggal_lahir ? \Carbon\Carbon::parse($kel->tanggal_lahir)->translatedFormat('d M Y') : '-' }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">{{ $kel->pekerjaan ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-left">
                                    @if($bisaKelola)<form action="{{ route('admin.kepegawaian.keluarga.destroy', $kel->id) }}" method="POST" onsubmit="return confirm('Hapus data tanggungan keluarga ini?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="aksi-hapus">Hapus</button>
                                    </form>@endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500 text-xs">Data tanggungan keluarga belum dimasukkan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Data keluarga di sini (tanggungan kepegawaian) terpisah dari keanggotaan jemaat. --}}
                @if($keluargaJemaat->isNotEmpty())
                <div class="mt-6 bg-slate-50 border border-slate-200 rounded-lg p-4">
                    <p class="text-sm font-medium text-slate-700">Tercatat sebagai "Keluarga Pendeta" di data Anggota Jemaat</p>
                    <p class="text-xs text-slate-500 mt-1">Daftar ini dikelola di modul Anggota Jemaat dan ikut pindah saat mutasi. Pastikan sesuai dengan tabel tanggungan di atas.</p>
                    <ul class="mt-3 space-y-1 text-xs">
                        @foreach($keluargaJemaat as $aj)
                            <li class="flex justify-between gap-2">
                                <span class="font-bold text-slate-800">{{ $aj->nama_lengkap }}</span>
                                <span class="text-slate-500">{{ $aj->jemaat->nama_jemaat ?? '-' }} · {{ $aj->status_keanggotaan }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                @endif
            </div>

            {{-- TAB 5: MUTASI --}}
            <div x-show="activeTab === 'mutasi'" x-cloak>
                <div class="flex justify-between items-center mb-6 border-b border-slate-200 pb-4">
                    <h4 class="card-title">Jejak Penugasan</h4>
                    @if($bisaKelola && ! $skMenunggu)
                    <a href="{{ route('admin.kepegawaian.pegawai.mutasi.create', $pegawai->id) }}" class="btn-primary">Catat Mutasi Baru</a>
                    @endif
                </div>
                <div class="border-l-2 border-slate-200 pl-6 space-y-6">
                    @forelse($pegawai->mutasiHistory ?? [] as $mutasi)
                    <div class="relative group">
                        <div class="absolute -left-[33px] top-1 h-4 w-4 rounded-full bg-yellow-600 border-4 border-white"></div>
                        <div class="mb-1 text-xs font-bold text-slate-400">TMT: {{ ($mutasi->tanggal_efektif ?? $mutasi->tanggal_sk)?->translatedFormat('d M Y') ?? '-' }}</div>
                        <h3 class="text-sm font-semibold text-slate-800">{{ $mutasi->labelJenis() }} — Ke: {{ $mutasi->penempatanTujuan() }} @if($mutasi->menunggu)<span class="badge-peringatan">Menunggu berlaku</span>@endif</h3>
                        @if($mutasi->alasan_khusus)<p class="text-xs text-slate-500">Alasan: {{ $mutasi->alasan_khusus }}</p>@endif
                        <p class="text-xs font-mono text-slate-500 mt-1">No SK: {{ $mutasi->nomor_sk }}</p>

                        <div class="mt-3 text-xs bg-yellow-50 p-4 rounded-lg border border-yellow-200 flex flex-col md:flex-row gap-6">
                            <div><span class="block text-xs font-bold text-yellow-700 mb-1">Dari Penempatan Asal</span> <span class="font-bold text-slate-900">{{ $mutasi->penempatanAsal() }}</span></div>
                            <div><span class="block text-xs font-bold text-yellow-700 mb-1">Ditetapkan Tanggal</span> <span class="font-bold text-slate-900">{{ $mutasi->tanggal_sk?->format('d/m/Y') ?? '-' }}</span></div>
                        </div>
                    </div>
                    @empty
                    <p class="text-slate-400 text-xs font-bold">Pegawai ini belum pernah mengalami pergerakan mutasi.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</div>

{{-- MODAL TAMBAH SK --}}
<div id="modalSK" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-brand-800/70 p-4">
    <div class="bg-white rounded-2xl shadow-halus w-full max-w-lg border border-slate-200/80 overflow-hidden">
        <div class="bg-slate-100 border-b border-slate-200 px-6 py-4 flex justify-between items-center">
            <h3 class="card-title">Catat Riwayat SK</h3>
            <button type="button" onclick="toggleModal('modalSK')" class="text-slate-400 hover:text-red-600"><i data-lucide="x"></i></button>
        </div>
        <form action="{{ route('admin.kepegawaian.sk.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="pegawai_id" value="{{ $pegawai->id }}">
            <div class="p-6 space-y-4">
                <div>
                    <label class="label">Jenis SK <span class="text-red-600">*</span></label>
                    <input type="text" name="jenis_sk" value="{{ old('jenis_sk') }}" required placeholder="Cth: SK Berkala / SK Jabatan" class="input w-full">
                </div>
                <div>
                    <label class="label">Nomor Registrasi SK <span class="text-red-600">*</span></label>
                    <input type="text" name="nomor_sk" value="{{ old('nomor_sk') }}" required class="input w-full font-mono">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label">Tanggal SK <span class="text-red-600">*</span></label>
                        <input type="date" name="tanggal_sk" value="{{ old('tanggal_sk') }}" required class="input w-full">
                    </div>
                    <div>
                        <label class="label">TMT SK <span class="text-red-600">*</span></label>
                        <input type="date" name="tmt_sk" value="{{ old('tmt_sk') }}" required class="input w-full">
                    </div>
                    <div>
                        <label class="label">Golongan Ruang</label>
                        <input type="text" name="golongan_baru" value="{{ old('golongan_baru') }}" placeholder="Cth: III/a" class="input w-full">
                    </div>
                    <div>
                        <label class="label">Jabatan Baru</label>
                        <input type="text" name="jabatan_baru" value="{{ old('jabatan_baru') }}" class="input w-full">
                    </div>
                </div>
                <div>
                    <label class="label">Pejabat Penanda Tangan</label>
                    <input type="text" name="pejabat_penanda_tangan" value="{{ old('pejabat_penanda_tangan') }}" class="input w-full">
                </div>
                <div>
                    <label class="label">Berkas SK (PDF/JPG, maks. 2MB)</label>
                    <input type="file" name="file_sk" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs">
                </div>
                <p class="text-xs text-slate-500">Golongan & jabatan dari SK dengan TMT terbaru otomatis menjadi golongan/jabatan terakhir pegawai.</p>
            </div>
            <div class="bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                <button type="button" onclick="toggleModal('modalSK')" class="bg-white border border-slate-200/80 text-slate-700 px-4 py-2 rounded-2xl text-xs font-bold shadow-halus">Batal</button>
                <button type="submit" class="bg-brand-800 text-white px-6 py-2 rounded-lg text-xs font-bold shadow-sm">Simpan SK</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL PENDIDIKAN --}}
<div id="modalPendidikan" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-brand-800/70 p-4">
    <div class="bg-white rounded-2xl shadow-halus w-full max-w-lg border border-slate-200/80 overflow-hidden">
        <div class="bg-slate-100 border-b border-slate-200 px-6 py-4 flex justify-between items-center">
            <h3 class="card-title">Tambah Studi Akademik</h3>
            <button type="button" onclick="toggleModal('modalPendidikan')" class="text-slate-400 hover:text-red-600"><i data-lucide="x"></i></button>
        </div>
        <form action="{{ route('admin.kepegawaian.pendidikan.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="pegawai_id" value="{{ $pegawai->id }}">
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label">Jenjang/Tingkat <span class="text-red-600">*</span></label>
                        <select name="jenjang" required class="input w-full">
                            <option value="SD">SD</option><option value="SMP">SMP</option><option value="SMA">SMA/SMK</option>
                            <option value="D3">Diploma III (D3)</option><option value="S1">Strata I (S1)</option><option value="S2">Strata II (S2)</option><option value="S3">Strata III (S3)</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Tahun Lulus <span class="text-red-600">*</span></label>
                        <input type="number" name="tahun_lulus" required placeholder="YYYY" min="1950" class="input w-full font-mono">
                    </div>
                </div>
                <div>
                    <label class="label">Nama Universitas / Institusi <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_institusi" required class="input w-full">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label">Fakultas / Jurusan</label>
                        <input type="text" name="jurusan" class="input w-full">
                    </div>
                    <div>
                        <label class="label">Gelar Akademis</label>
                        <input type="text" name="gelar_akademis" placeholder="Cth: S.Th" class="input w-full">
                    </div>
                    <div>
                        <label class="label">Nomor Ijazah</label>
                        <input type="text" name="nomor_ijazah" class="input w-full font-mono">
                    </div>
                    <div>
                        <label class="label">Berkas Ijazah</label>
                        <input type="file" name="file_ijazah" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs">
                    </div>
                </div>
            </div>
            <div class="bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                <button type="button" onclick="toggleModal('modalPendidikan')" class="bg-white border border-slate-200/80 px-4 py-2 rounded-2xl text-xs font-bold shadow-halus">Batal</button>
                <button type="submit" class="bg-brand-800 text-white px-6 py-2 rounded-lg text-xs font-bold shadow-sm">Simpan Studi</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL KELUARGA --}}
<div id="modalKeluarga" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-brand-800/70 p-4">
    <div class="bg-white rounded-2xl shadow-halus w-full max-w-lg border border-slate-200/80 overflow-hidden">
        <div class="bg-slate-100 border-b border-slate-200 px-6 py-4 flex justify-between items-center">
            <h3 class="card-title">Tambah Tanggungan Keluarga</h3>
            <button type="button" onclick="toggleModal('modalKeluarga')" class="text-slate-400 hover:text-red-600"><i data-lucide="x"></i></button>
        </div>
        <form action="{{ route('admin.kepegawaian.keluarga.store') }}" method="POST">
            @csrf
            <input type="hidden" name="pegawai_id" value="{{ $pegawai->id }}">
            <div class="p-6 space-y-4">
                <div>
                    <label class="label">Nama Lengkap Anggota Keluarga <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_lengkap" required class="input w-full">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label">Hubungan <span class="text-red-600">*</span></label>
                        <select name="hubungan" required class="input w-full">
                            <option value="Suami">Suami</option><option value="Istri">Istri</option><option value="Anak">Anak</option><option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="input w-full">
                            <option value="L">Laki-Laki</option><option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="label">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" class="input w-full">
                    </div>
                    <div>
                        <label class="label">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" class="input w-full">
                    </div>
                </div>
                <div>
                    <label class="label">Pekerjaan / Aktivitas</label>
                    <input type="text" name="pekerjaan" class="input w-full">
                </div>
                <div class="mt-4 bg-yellow-50 p-3 rounded-lg border border-yellow-200">
                    <label class="inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="status_tunjangan" value="1" class="rounded-lg border-slate-400 text-brand-800 focus:ring-brand-800 h-4 w-4" checked>
                        <span class="ml-2 text-sm font-medium text-slate-700">Masuk Dalam Tanggungan (Tunjangan Keluarga)</span>
                    </label>
                </div>
            </div>
            <div class="bg-slate-50 border-t border-slate-200 px-6 py-4 flex justify-end gap-3">
                <button type="button" onclick="toggleModal('modalKeluarga')" class="bg-white border border-slate-200/80 px-4 py-2 rounded-2xl text-xs font-bold shadow-halus">Batal</button>
                <button type="submit" class="bg-brand-800 text-white px-6 py-2 rounded-lg text-xs font-bold shadow-sm">Simpan Tanggungan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function toggleModal(modalID) {
        const modal = document.getElementById(modalID);
        if (modal.classList.contains('hidden')) {
            modal.classList.remove('hidden');
        } else {
            modal.classList.add('hidden');
        }
    }
</script>
@endpush
@endsection