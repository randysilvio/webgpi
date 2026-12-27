@extends('layouts.publik')

@section('title', ($setting->site_name ?? 'Sinode GPI Papua').' | '.($setting->site_tagline ?? 'Gereja Protestan Indonesia di Papua'))

@section('content')
@php
    $namaSitus = $setting->site_name ?? 'Sinode GPI Papua';
    $angka = fn ($n) => number_format($n ?? 0, 0, ',', '.');
    $st = $statistik ?? [];
    $wilayahUrut = $wilayah->sortByDesc('jemaat_count')->values();
    // Sebagian data klasis sudah memuat kata "Klasis" pada namanya.
    $namaKlasis = fn ($n) => preg_replace('/^klasis\s+/i', '', $n);
@endphp

{{-- ===== PEMBUKA: foto berita terbaru bergantian ===== --}}
@php
    $berfoto = $posts->filter(fn ($p) => $p->image_path && Storage::disk('public')->exists($p->image_path))->take(3)->values();
    // Daftar di bawahnya tidak mengulang berita pembuka, kecuali beritanya masih sedikit.
    $lainnya = $posts->reject(fn ($p) => $berfoto->contains($p));
    $daftar = ($lainnya->count() >= 3 ? $lainnya : $posts)->take(5);
    ['visi' => $visi, 'misi' => $misi] = $setting->visiMisi();
    $fotoTentang = ($setting->about_image_path ?? null) && Storage::disk('public')->exists($setting->about_image_path) ? Storage::url($setting->about_image_path) : null;
@endphp
<script>
    // Pembuka: foto lama terdorong keluar dan foto baru masuk dari sisi yang sama dengan arah geser; tulisannya menyusul.
    window.panggung = (jumlah) => ({
        aktif: 0, jumlah, jeda: false, mulaiX: null,
        geser(n) { this.ke((this.aktif + n + jumlah) % jumlah, n); },
        ke(tuju, arah) {
            const dari = this.aktif;
            if (tuju === dari || jumlah < 2) return;
            this.aktif = tuju;
            if (! document.documentElement.classList.contains('gerak') || ! this.$refs.foto.animate) return;
            const foto = [...this.$refs.foto.children], teks = [...this.$refs.teks.children], tampak = { visibility: 'visible' };
            this.$root.getAnimations({ subtree: true }).forEach((a) => a.id === 'geser' && a.cancel());
            const gerak = (el, a, b, atur) => el.animate([a, b], { id: 'geser', duration: 1250, easing: 'cubic-bezier(.62, 0, .12, 1)', ...atur });
            gerak(foto[dari], { translate: '0 0', ...tampak }, { translate: -arah * 100 + '% 0', ...tampak });
            gerak(foto[dari].firstElementChild, { translate: '0 0' }, { translate: arah * 40 + '% 0' });
            gerak(foto[tuju], { translate: arah * 100 + '% 0' }, { translate: '0 0' });
            gerak(foto[tuju].firstElementChild, { translate: -arah * 40 + '% 0' }, { translate: '0 0' });
            gerak(teks[dari], { opacity: 1, translate: '0 0', ...tampak }, { opacity: 0, translate: -arah * 24 + 'px 0', ...tampak }, { duration: 420, easing: 'cubic-bezier(.5, 0, .9, .6)' });
            [...teks[tuju].children].forEach((el, i) => gerak(el, { opacity: 0, translate: arah * 36 + 'px 0' }, { opacity: 1, translate: '0 0' }, { duration: 1150, delay: 360 + i * 85, easing: 'cubic-bezier(.16, 1, .3, 1)', fill: 'backwards' }));
        },
    });
</script>
<section id="beranda" class="panggung" aria-label="Berita utama" x-data="panggung({{ max(1, $berfoto->count()) }})"
         :class="{ jeda }" @mouseenter="jeda = true" @mouseleave="jeda = false"
         @touchstart.passive="mulaiX = $event.touches[0].clientX"
         @touchend="if (mulaiX !== null) { const d = $event.changedTouches[0].clientX - mulaiX; if (Math.abs(d) > 50) geser(d < 0 ? 1 : -1); } mulaiX = null"
         @keydown.arrow-right="geser(1)" @keydown.arrow-left="geser(-1)">
    <h1 class="sr-only">{{ $namaSitus }}</h1>
    @if($berfoto->isNotEmpty())
        <div class="panggung-foto" x-ref="foto">
            @foreach($berfoto as $i => $post)
                <a href="{{ route('posts.public.show', $post->slug) }}" tabindex="-1" aria-hidden="true" class="{{ $i === 0 ? 'aktif' : '' }}" :class="{ aktif: aktif === {{ $i }} }" data-foto="{{ route('posts.public.show', $post->slug, false) }}"><img src="{{ Storage::url($post->image_path) }}" alt="" draggable="false" @if($i === 0) fetchpriority="high" @endif></a>
            @endforeach
        </div>
        <div class="panggung-isi">
            <div class="panggung-teks" x-ref="teks">
                @foreach($berfoto as $i => $post)
                    <article class="{{ $i === 0 ? 'aktif' : '' }}" :class="{ aktif: aktif === {{ $i }} }">
                        <time class="buka block text-[16px] text-white/75" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
                        <h2 class="buka huruf-judul mt-3 text-[32px] sm:text-[44px] xl:text-[54px]" style="--d: .24s; line-height: 1.06">
                            <a href="{{ route('posts.public.show', $post->slug) }}">{{ $post->title }}</a>
                        </h2>
                        <p class="buka mt-5 max-w-[48ch] text-white/80 line-clamp-3" style="--d: .33s">{{ $post->ringkasan(180) }}</p>
                        <a href="{{ route('posts.public.show', $post->slug) }}" class="buka tombol tombol-terang mt-7" style="--d: .42s">Baca berita</a>
                    </article>
                @endforeach
            </div>
            @if($berfoto->count() > 1)
                <div class="mt-8 flex items-center gap-5">
                    <div class="grid flex-1 gap-3" style="grid-template-columns: repeat({{ $berfoto->count() }}, minmax(0, 1fr))">
                        @foreach($berfoto as $i => $post)
                            <button type="button" class="py-4" @click="ke({{ $i }}, {{ $i }} > aktif ? 1 : -1)" aria-current="{{ $i === 0 ? 'true' : 'false' }}" :aria-current="aktif === {{ $i }} ? 'true' : 'false'" aria-label="Berita {{ $i + 1 }}: {{ $post->title }}">
                                <span class="bilah"><span @animationend="geser(1)"></span></span>
                            </button>
                        @endforeach
                    </div>
                    <div class="flex">
                        <button type="button" class="grid h-11 w-11 place-items-center text-white/80 transition-colors duration-300 hover:text-white" @click="geser(-1)" aria-label="Berita sebelumnya"><i data-lucide="chevron-left" class="h-6 w-6"></i></button>
                        <button type="button" class="grid h-11 w-11 place-items-center text-white/80 transition-colors duration-300 hover:text-white" @click="geser(1)" aria-label="Berita berikutnya"><i data-lucide="chevron-right" class="h-6 w-6"></i></button>
                    </div>
                </div>
            @endif
        </div>
    @else
        {{-- Belum ada berita berfoto: sapaan dengan foto dari pengaturan. --}}
        <div class="panggung-foto">@if($fotoTentang)<a class="aktif" href="#tentang" tabindex="-1" aria-hidden="true"><img src="{{ $fotoTentang }}" alt=""></a>@endif</div>
        <div class="panggung-isi">
            <div class="panggung-teks">
                <div class="aktif">
                    <p class="buka huruf-judul text-[38px] sm:text-[52px] xl:text-[60px]" style="line-height: 1.06">Bersekutu, bersaksi, dan melayani di Tanah Papua</p>
                    <a href="#tentang" class="buka tombol tombol-terang mt-8" style="--d: .3s">Mengenal GPI Papua</a>
                </div>
            </div>
        </div>
    @endif
</section>

{{-- ===== SAPAAN ===== --}}
<section class="sapaan py-16 md:py-24">
    <canvas data-kain="beranda" aria-hidden="true"></canvas>
    @include('layouts.partials.kain-stola')
    <div class="wadah" data-muncul>
        <p class="huruf-judul max-w-[30ch] text-[25px] sm:text-[31px] lg:text-[37px]" style="font-weight: 500; line-height: 1.28; color: var(--biru)">{{ $setting->hero_text ?? 'Bersekutu, bersaksi, dan melayani di Tanah Papua.' }}</p>
        @if($setting->site_tagline ?? null)<p class="mt-5" style="color: var(--abu)">{{ $setting->site_tagline }}</p>@endif
    </div>
</section>

{{-- ===== BERITA ===== --}}
@if($posts->isNotEmpty())
<section id="berita" class="py-20 md:py-28">
    <div class="wadah">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-4 md:mb-12" data-muncul>
            <h2 class="judul-seksi">Berita terkini</h2>
            <a href="{{ route('posts.public.index') }}" class="tautan">Semua berita</a>
        </div>
        @include('posts._sorotan', ['items' => $daftar])
    </div>
</section>
@endif

{{-- ===== TENTANG ===== --}}
<section id="tentang" class="py-20 md:py-28" style="background: var(--lembut)">
    <div class="wadah">
        <div class="grid items-center gap-x-16 gap-y-10 lg:grid-cols-12">
            <div class="{{ $fotoTentang ? 'lg:col-span-6' : 'lg:col-span-9' }}" data-muncul="kiri">
                <h2 class="judul-seksi">Gereja yang tumbuh dari pekabaran Injil dan hidup bersama masyarakat Papua</h2>
                <p class="teks-lead mt-6">{{ $setting->about_us ?? 'GPI di Papua lahir dari pekabaran Injil dan pelayanan badan-badan zending serta Gereja Protestan Maluku. Sebagai bagian dari gereja Kristus yang esa, kudus, am, dan rasuli, kami terpanggil menjadi berkat di tengah masyarakat, bangsa, dan negara.' }}</p>
            </div>
            @if($fotoTentang)
                <div class="lg:col-span-6" data-muncul="kanan">
                    <img src="{{ $fotoTentang }}" alt="{{ $namaSitus }}" class="aspect-[3/2] w-full rounded-lg object-cover">
                </div>
            @endif
        </div>
        @if(($st['jemaat'] ?? 0) > 0)
            <dl class="mt-14 grid grid-cols-2 gap-x-8 gap-y-8 border-t pt-8 lg:grid-cols-4" style="border-color: #cfd5e2" data-muncul>
                @foreach([['anggota', 'Anggota jemaat'], ['jemaat', 'Jemaat'], ['klasis', 'Klasis'], ['pendeta', 'Pendeta aktif']] as [$kunci, $label])
                    <div class="flex flex-col-reverse">
                        <dt style="color: var(--abu)">{{ $label }}</dt>
                        <dd class="huruf-judul text-[40px] tabular-nums md:text-[52px]" style="color: var(--biru)" data-hitung="{{ (int) ($st[$kunci] ?? 0) }}">{{ $angka($st[$kunci] ?? 0) }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
</section>

{{-- ===== VISI DAN MISI ===== --}}
<section id="visi-misi" class="py-20 text-white md:py-28" style="background: var(--biru)">
    <div class="wadah grid gap-x-20 gap-y-14 lg:grid-cols-12">
        <div class="{{ $misi ? 'lg:col-span-5' : 'lg:col-span-10' }}">
            <div class="lg:sticky lg:top-28" data-muncul>
                <h2 class="judul-seksi">Visi</h2>
                <p class="mt-6 text-[21px] leading-[1.55] text-white/90 sm:text-[24px]">{{ $visi ?: 'Jemaat yang berakar kuat dalam iman kepada Yesus Kristus, bersaksi, melayani, dan membawa damai sejahtera bagi sesama serta alam Papua.' }}</p>
            </div>
        </div>
        @if($misi)
            <div class="lg:col-span-7">
                <h2 class="judul-seksi" data-muncul>Misi</h2>
                <ol class="mt-6" data-muncul>
                    @foreach($misi as $n => $butir)
                        <li class="grid grid-cols-[2.25rem_minmax(0,1fr)] gap-x-4 border-t border-white/20 py-6 sm:grid-cols-[3rem_minmax(0,1fr)]">
                            <span class="huruf-judul text-[22px] tabular-nums text-white/55" aria-hidden="true">{{ $n + 1 }}</span>
                            <div>
                                @if($butir['judul'])<h3 class="huruf-judul text-[22px]">{{ $butir['judul'] }}</h3>@endif
                                <p class="{{ $butir['judul'] ? 'mt-2' : '' }} max-w-[60ch] text-white/80">{{ $butir['isi'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </div>
</section>

{{-- ===== PELAYANAN ===== --}}
<section id="pelayanan" class="py-20 md:py-28">
    <div class="wadah">
        <h2 class="judul-seksi max-w-[22ch]" data-muncul>Pelayanan yang menjangkau umat dan masyarakat</h2>
        <div class="mt-12 grid gap-x-12 gap-y-10 sm:grid-cols-2 lg:grid-cols-3" data-muncul>
            @forelse($services as $service)
                <article class="border-t-2 pt-6" style="border-color: var(--biru)">
                    <h3 class="huruf-judul text-[25px]">{{ $service->title }}</h3>
                    @if($service->description)<p class="mt-3" style="color: var(--abu)">{{ $service->description }}</p>@endif
                    @if(count($service->list_items_array) > 0)
                        <ul class="mt-4 list-disc space-y-1.5 pl-5" style="color: var(--abu)">
                            @foreach($service->list_items_array as $item)<li>{{ $item }}</li>@endforeach
                        </ul>
                    @endif
                </article>
            @empty
                {{-- Bawaan bila daftar layanan belum diisi di panel admin. --}}
                @foreach([
                    ['Persekutuan', 'Ibadah Minggu, ibadah keluarga, dan persekutuan sektor yang mempererat kehidupan berjemaat.'],
                    ['Kesaksian', 'Pekabaran Injil serta pembinaan iman bagi anak, remaja, pemuda, kaum dewasa, hingga lanjut usia.'],
                    ['Pelayanan kasih', 'Kepedulian sosial, pendidikan, dan pendampingan bagi sesama serta pemeliharaan alam Papua.'],
                ] as [$judul, $isi])
                    <article class="border-t-2 pt-6" style="border-color: var(--biru)">
                        <h3 class="huruf-judul text-[25px]">{{ $judul }}</h3>
                        <p class="mt-3" style="color: var(--abu)">{{ $isi }}</p>
                    </article>
                @endforeach
            @endforelse
        </div>
        @if($wadah->isNotEmpty())
            <div class="mt-16" data-muncul>
                <h3 class="huruf-judul text-[25px]">Pelayanan kategorial</h3>
                <dl class="mt-6 grid grid-cols-2 gap-x-8 gap-y-6 md:grid-cols-3 lg:grid-cols-5">
                    @foreach($wadah as $w)
                        <div>
                            <dt class="font-semibold">{{ $w->nama_wadah }}</dt>
                            @if($w->nama_lengkap && $w->nama_lengkap !== $w->nama_wadah)<dd class="mt-0.5 text-[15.5px] leading-snug" style="color: var(--abu)">{{ $w->nama_lengkap }}</dd>@endif
                        </div>
                    @endforeach
                </dl>
            </div>
        @endif
    </div>
</section>

{{-- ===== TAHUN GEREJAWI ===== --}}
@include('layouts.partials.tahun-gerejawi')

{{-- ===== WILAYAH: peta Tanah Papua dari data klasis ===== --}}
@if($wilayahUrut->isNotEmpty())
<section id="wilayah" class="py-20 md:py-28" style="background: var(--lembut)" x-data="{ pilih: null }">
    <div class="wadah">
        <div class="grid items-end gap-x-16 gap-y-5 lg:grid-cols-12">
            <h2 class="judul-seksi lg:col-span-6" data-muncul>{{ $angka($wilayahUrut->sum('jemaat_count')) }} jemaat dalam {{ $wilayahUrut->count() }} klasis di Tanah Papua</h2>
            <p class="lg:col-span-5 lg:col-start-8" style="color: var(--abu)" data-muncul>Setiap klasis menghimpun jemaat di kabupaten dan kota sekitarnya. <a href="#kontak" class="tautan">Tanyakan jemaat terdekat</a></p>
        </div>
        <div class="mt-12 grid items-center gap-x-16 gap-y-10 lg:grid-cols-12">
            @if($peta)
                <div class="relative lg:col-span-7" data-muncul="kiri">
                    <svg viewBox="0 0 {{ $peta['lebar'] }} {{ $peta['tinggi'] }}" class="peta-papua block w-full" role="img" aria-label="Peta Tanah Papua dengan letak klasis" @mouseleave="pilih = null">
                        <path class="daratan" d="{{ $peta['daratan'] }}"/>
                        @foreach($wilayahUrut as $k)
                            @if($b = $peta['klasis'][$k->id] ?? null)
                                <g :class="{ nyala: pilih === {{ $k->id }} }" @mouseenter="pilih = {{ $k->id }}" @click="pilih = {{ $k->id }}">
                                    @if($b['d'])<path class="wilayah" d="{{ $b['d'] }}"/>@endif
                                    @if($b['x'] !== null)<circle class="titik" cx="{{ $b['x'] }}" cy="{{ $b['y'] }}" r="9"/>@endif
                                </g>
                            @endif
                        @endforeach
                    </svg>
                    @foreach($wilayahUrut as $k)
                        @if(($b = $peta['klasis'][$k->id] ?? null) && $b['x'] !== null)
                            <span x-show="pilih === {{ $k->id }}" x-cloak x-transition.opacity.duration.300ms class="pointer-events-none absolute whitespace-nowrap rounded px-3 py-1.5 text-[15px] font-semibold text-white" aria-hidden="true"
                                  style="background: var(--tinta); top: {{ round($b['y'] / $peta['tinggi'] * 100, 2) }}%; left: {{ round($b['x'] / $peta['lebar'] * 100, 2) }}%; transform: translate({{ $b['x'] < $peta['lebar'] * .2 ? '-12%' : ($b['x'] > $peta['lebar'] * .75 ? '-88%' : '-50%') }}, calc(-100% - 14px))">Klasis {{ $namaKlasis($k->nama_klasis) }}</span>
                        @endif
                    @endforeach
                </div>
            @endif
            <ul class="daftar-klasis {{ $peta ? 'lg:col-span-5' : 'lg:col-span-12' }}" data-muncul>
                @foreach($wilayahUrut as $k)
                    <li class="flex items-center justify-between gap-6 border-b py-4" style="border-color: #cfd5e2" :class="{ nyala: pilih === {{ $k->id }} }" @mouseenter="pilih = {{ $k->id }}" @mouseleave="pilih = null" @click="pilih = {{ $k->id }}">
                        <div class="min-w-0">
                            <p class="huruf-judul text-[21px]">Klasis {{ $namaKlasis($k->nama_klasis) }}</p>
                            @if($k->pusat_klasis || $k->kabupaten_kota)<p class="text-[15px]" style="color: var(--abu)">{{ $k->pusat_klasis ?: $k->kabupaten_kota }}</p>@endif
                        </div>
                        <p class="whitespace-nowrap"><span class="font-semibold tabular-nums">{{ $angka($k->jemaat_count) }}</span> jemaat</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
@endif

{{-- ===== KONTAK ===== --}}
<section id="kontak" class="py-20 md:py-28">
    <div class="wadah grid gap-x-16 gap-y-10 lg:grid-cols-12">
        <div class="lg:col-span-5" data-muncul>
            <h2 class="judul-seksi">Hubungi kantor sinode</h2>
            <p class="teks-lead mt-5">Sampaikan pertanyaan, permohonan pelayanan, atau masukan. Sekretariat akan membalas melalui email.</p>
            <dl class="mt-8 border-t" style="border-color: var(--garis)">
                @foreach([['Alamat', ($setting->contact_address ?? null) ?: \App\Support\Kop::ALAMAT_SINODE], ['Telepon', $setting->contact_phone ?? null], ['Email', $setting->contact_email ?? null], ['Jam kerja', $setting->work_hours ?? null]] as [$label, $nilai])
                    @if($nilai)
                        <div class="grid grid-cols-[7rem_minmax(0,1fr)] gap-4 border-b py-3" style="border-color: var(--garis)">
                            <dt style="color: var(--abu)">{{ $label }}</dt>
                            <dd class="whitespace-pre-line [overflow-wrap:anywhere]">{{ $nilai }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        </div>
        <div class="lg:col-span-7" data-muncul>
            <form action="{{ route('contact.store') }}" method="POST" class="space-y-5 rounded-lg p-6 sm:p-9" style="background: var(--lembut)">
                @csrf
                @if(session('success'))
                    <div class="alert alert-success !mb-0">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger !mb-0">{{ session('error') }}</div>
                @endif
                {{-- Jebakan spam: dibiarkan kosong oleh manusia. --}}
                <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="label" for="name">Nama</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="255" class="input">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required class="input">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="phone">Telepon (tidak wajib)</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" class="input">
                        @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="subject">Perihal</label>
                        <select id="subject" name="subject" required class="input">
                            <option value="" disabled @selected(! old('subject'))>Pilih perihal</option>
                            @foreach(['Informasi Umum', 'Pelayanan Gereja', 'Kegiatan & Acara', 'Dukungan / Donasi', 'Lainnya'] as $perihal)
                                <option value="{{ $perihal }}" @selected(old('subject') === $perihal)>{{ $perihal }}</option>
                            @endforeach
                        </select>
                        @error('subject') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="label" for="message">Pesan</label>
                    <textarea id="message" name="message" rows="5" required maxlength="5000" class="input">{{ old('message') }}</textarea>
                    @error('message') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="tombol tombol-isi">Kirim pesan</button>
            </form>
        </div>
    </div>
</section>

@if(session('success') || session('error') || $errors->any())
    @push('scripts')
        <script>document.getElementById('kontak')?.scrollIntoView();</script>
    @endpush
@endif
@endsection
