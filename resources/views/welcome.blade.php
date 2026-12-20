@extends('layouts.publik')

@section('title', ($setting->site_name ?? 'Sinode GPI Papua').' · '.($setting->site_tagline ?? 'Gereja Protestan Indonesia di Papua'))

@section('content')
@php
    $namaSitus = $setting->site_name ?? 'Sinode GPI Papua';
    $angka = fn ($n) => number_format($n ?? 0, 0, ',', '.');
    $ikonLayanan = ['cross' => 'cross', 'book' => 'book-open', 'heart' => 'heart', 'users' => 'users', 'hands-helping' => 'hand-heart', 'calendar' => 'calendar-days'];
    $st = $statistik ?? [];
    $wilayahUrut = $wilayah->sortByDesc('jemaat_count')->values();
    $maksJemaat = max(1, (int) $wilayahUrut->max('jemaat_count'));
@endphp

{{-- ===== PEMBUKA: geser tiga berita terbaru ===== --}}
@php $sorotan = $posts->take(3); @endphp
<section id="beranda" class="relative isolate overflow-hidden text-white" style="background: var(--biru)"
         x-data="{ aktif: 0, jumlah: {{ max(1, $sorotan->count()) }}, jeda: false, mulaiX: null,
                   geser(n) { this.aktif = (this.aktif + n + this.jumlah) % this.jumlah } }"
         x-init="setInterval(() => { if (!jeda && jumlah > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) geser(1) }, 7000)"
         @mouseenter="jeda = true" @mouseleave="jeda = false"
         @touchstart.passive="mulaiX = $event.touches[0].clientX"
         @touchend="if (mulaiX !== null) { const d = $event.changedTouches[0].clientX - mulaiX; if (Math.abs(d) > 50) geser(d < 0 ? 1 : -1); mulaiX = null }"
         @keydown.arrow-right.window="geser(1)" @keydown.arrow-left.window="geser(-1)">
    <h1 class="sr-only">{{ $namaSitus }}</h1>

    <div class="relative min-h-[640px] lg:min-h-[min(100svh,820px)]">
        @forelse($sorotan as $i => $post)
            @php $adaGambar = $post->image_path && Storage::disk('public')->exists($post->image_path); @endphp
            <article class="absolute inset-0 flex transition-opacity duration-700"
                     :class="aktif === {{ $i }} ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none'"
                     :aria-hidden="aktif !== {{ $i }}">
                @if($adaGambar)
                    <img src="{{ Storage::url($post->image_path) }}" alt="" class="absolute inset-0 h-full w-full object-cover" @if($i > 0) loading="lazy" @endif>
                    <div class="absolute inset-0" style="background: linear-gradient(0deg, rgba(14,13,18,.92) 0%, rgba(14,13,18,.55) 45%, rgba(14,13,18,.15) 100%)"></div>
                @else
                    <div class="absolute inset-0" style="background: radial-gradient(120% 90% at 85% 10%, var(--biru-muda) 0%, var(--biru) 45%, #0b1838 100%)"></div>
                @endif

                <div class="wadah relative w-full flex flex-col justify-end pt-32 pb-32 lg:pb-36">
                    <div class="max-w-[760px]">
                        <p class="text-[15px] font-semibold" style="color: var(--pink)">
                            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('d F Y') }}</time>
                        </p>
                        <h2 class="huruf-judul mt-3 font-black text-[38px] sm:text-[52px] lg:text-[64px]">
                            <a href="{{ route('posts.public.show', $post->slug) }}" class="hover:underline decoration-2 underline-offset-[6px]">{{ $post->title }}</a>
                        </h2>
                        <p class="mt-5 text-[17px] leading-relaxed text-white/80 max-w-[60ch] line-clamp-3">{{ \Illuminate\Support\Str::limit(strip_tags($post->content), 220) }}</p>
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <a href="{{ route('posts.public.show', $post->slug) }}" class="tombol tombol-terang">Baca berita <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
                            <button type="button" class="tombol tombol-garis"
                                    x-data="{ salin: false }"
                                    @click="navigator.clipboard?.writeText(@js(route('posts.public.show', $post->slug))).then(() => { salin = true; setTimeout(() => salin = false, 2000) })">
                                <i data-lucide="link" class="w-4 h-4"></i>
                                <span x-text="salin ? 'Tautan disalin' : 'Salin tautan'">Salin tautan</span>
                            </button>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            {{-- Belum ada berita: tampilkan sapaan. --}}
            <div class="absolute inset-0 flex">
                <div class="absolute inset-0" style="background: radial-gradient(120% 90% at 85% 10%, var(--biru-muda) 0%, var(--biru) 45%, #0b1838 100%)"></div>
                <div class="wadah relative w-full pt-32 pb-20 lg:pt-40 flex flex-col justify-center">
                    <p class="alis alis-terang">Gereja Protestan Indonesia di Papua</p>
                    <p class="huruf-judul mt-5 font-black text-[44px] sm:text-[58px] lg:text-[72px] max-w-[680px]">Bersekutu, bersaksi, dan melayani di Tanah Papua</p>
                    <p class="mt-6 text-[18px] text-white/85 max-w-[52ch]">{{ $setting->hero_text ?? 'Kabar gereja, pelayanan, dan informasi resmi '.$namaSitus.'.' }}</p>
                    <div class="mt-10 flex flex-wrap gap-3">
                        <a href="#tentang" class="tombol tombol-terang">Mengenal kami <i data-lucide="arrow-down" class="w-4 h-4"></i></a>
                        <a href="{{ route('posts.public.index') }}" class="tombol tombol-garis">Berita dan kegiatan</a>
                    </div>
                </div>
            </div>
        @endforelse

        {{-- Kendali geser --}}
        @if($sorotan->count() > 1)
            <div class="absolute inset-x-0 bottom-0 z-20">
                <div class="wadah pb-8 flex items-center gap-5">
                    <div class="flex-1 grid gap-3" style="grid-template-columns: repeat({{ $sorotan->count() }}, minmax(0, 1fr))">
                        @foreach($sorotan as $i => $post)
                            <button type="button" @click="aktif = {{ $i }}" class="group text-left min-w-0" :aria-current="aktif === {{ $i }}">
                                <span class="block h-[3px] rounded-full transition-colors" :class="aktif === {{ $i }} ? 'bg-[color:var(--pink)]' : 'bg-white/30 group-hover:bg-white/60'"></span>
                                <span class="hidden md:block mt-3 text-[14px] leading-snug truncate transition-colors" :class="aktif === {{ $i }} ? 'text-white' : 'text-white/55 group-hover:text-white/80'">{{ $post->title }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <button type="button" @click="geser(-1)" class="grid place-items-center w-11 h-11 rounded-full border border-white/40 hover:bg-white/10" aria-label="Berita sebelumnya"><i data-lucide="arrow-left" class="w-5 h-5"></i></button>
                        <button type="button" @click="geser(1)" class="grid place-items-center w-11 h-11 rounded-full border border-white/40 hover:bg-white/10" aria-label="Berita berikutnya"><i data-lucide="arrow-right" class="w-5 h-5"></i></button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>

{{-- ===== SOROTAN BERITA: beberapa kartu berita terkini ===== --}}
@if($posts->isNotEmpty())
<section id="sorotan" class="py-20 md:py-24">
    <div class="wadah">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-10" data-muncul>
            <div>
                <p class="alis">Sorotan</p>
                <h2 class="judul-seksi mt-4">Berita terkini</h2>
            </div>
            <a href="{{ route('posts.public.index') }}" class="tautan-panah shrink-0">Semua berita <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
        </div>
        <div data-muncul>
            @include('posts._sorotan', ['items' => $posts->take(5)])
        </div>
    </div>
</section>
@endif

{{-- ===== TENTANG ===== --}}
<section id="tentang" class="py-20 md:py-28 {{ $posts->isNotEmpty() ? 'border-t' : '' }}" style="border-color: var(--garis)">
    <div class="wadah grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-7" data-muncul>
            <p class="alis">Tentang kami</p>
            <h2 class="judul-seksi mt-4">Gereja yang tumbuh dari pekabaran Injil dan hidup bersama masyarakat Papua</h2>
            <p class="teks-lead mt-6">{{ $setting->about_us ?? 'GPI di Papua lahir dari pekabaran Injil dan pelayanan badan-badan zending serta Gereja Protestan Maluku. Sebagai bagian dari gereja Kristus yang esa, kudus, am, dan rasuli, kami terpanggil menjadi berkat di tengah masyarakat, bangsa, dan negara.' }}</p>
            @if(($st['jemaat'] ?? 0) > 0)
                {{-- Angka pelayanan; berhitung naik saat terlihat. --}}
                <dl class="mt-10 grid grid-cols-2 sm:grid-cols-4 border-t" style="border-color: var(--garis)">
                    @foreach([['anggota', 'Anggota'], ['jemaat', 'Jemaat'], ['klasis', 'Klasis'], ['pendeta', 'Pendeta']] as $j => [$kunci, $label])
                        <div class="pt-6 pb-2 {{ $j % 2 ? 'pl-6' : '' }} sm:pl-6 sm:first:pl-0 {{ $j > 0 ? 'sm:border-l' : '' }}" style="border-color: var(--garis)">
                            <dd class="huruf-judul font-extrabold text-[34px] md:text-[40px] tabular-nums" style="color: var(--biru)" data-hitung="{{ (int) ($st[$kunci] ?? 0) }}">{{ $angka($st[$kunci] ?? 0) }}</dd>
                            <dt class="mt-1 text-[13px] font-semibold uppercase tracking-[.12em]" style="color: var(--abu)">{{ $label }}</dt>
                        </div>
                    @endforeach
                </dl>
            @endif
            @if(($setting->about_image_path ?? null) && Storage::disk('public')->exists($setting->about_image_path))
                <img src="{{ Storage::url($setting->about_image_path) }}" alt="{{ $namaSitus }}" class="mt-10 w-full aspect-[16/9] object-cover rounded-2xl">
            @endif
        </div>
        <div class="lg:col-span-5 lg:pl-10 lg:border-l" style="border-color: var(--garis)" data-muncul>
            <p class="alis">Visi</p>
            <p class="huruf-judul mt-3 font-bold text-[26px] md:text-[30px]" style="color: var(--biru); line-height: 1.2">{{ $setting->vision ?? 'Jemaat yang berakar kuat dalam iman kepada Yesus Kristus, bersaksi, melayani, dan membawa damai sejahtera bagi sesama serta alam Papua.' }}</p>
            <div class="mt-10 grid grid-cols-2 gap-6 text-[15px]">
                @if($setting->contact_address ?? null)
                    <div class="col-span-2">
                        <p class="text-[13px]" style="color: var(--abu)">Kantor sinode</p>
                        <p class="mt-1 whitespace-pre-line">{{ $setting->contact_address }}</p>
                    </div>
                @endif
                @if($setting->work_hours ?? null)
                    <div class="col-span-2">
                        <p class="text-[13px]" style="color: var(--abu)">Jam pelayanan kantor</p>
                        <p class="mt-1">{{ $setting->work_hours }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- ===== PELAYANAN ===== --}}
<section id="pelayanan" class="text-white" style="background: var(--biru)">
    <div class="wadah py-20 md:py-24">
        <div class="grid gap-6 lg:grid-cols-12 lg:items-end" data-muncul>
            <div class="lg:col-span-7">
                <p class="alis alis-terang">Pelayanan</p>
                <h2 class="judul-seksi mt-4">Pelayanan yang menjangkau umat dan masyarakat</h2>
            </div>
            <p class="lg:col-span-5 text-[17px] text-white/75">Meneladani pelayanan Yesus Kristus, gereja hadir melalui ibadah, pembinaan, dan kepedulian sosial di setiap jemaat.</p>
        </div>
        <div class="mt-14 grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-3" data-muncul>
            @forelse($services as $service)
                <article class="border-t border-white/20 pt-6">
                    <i data-lucide="{{ $ikonLayanan[$service->icon] ?? 'circle-dot' }}" class="w-7 h-7" style="color: var(--pink)"></i>
                    <h3 class="huruf-judul mt-5 font-bold text-[22px]">{{ $service->title }}</h3>
                    @if($service->description)
                        <p class="mt-3 text-[15px] leading-relaxed text-white/75">{{ $service->description }}</p>
                    @endif
                    @if(count($service->list_items_array) > 0)
                        <ul class="mt-4 space-y-1.5 text-[15px] text-white/75">
                            @foreach($service->list_items_array as $item)
                                <li class="flex gap-2.5"><span class="mt-[9px] h-1.5 w-1.5 shrink-0 rounded-full" style="background: var(--pink)"></span>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @empty
                {{-- Bawaan bila daftar layanan belum diisi di panel admin. --}}
                @foreach([
                    ['users', 'Persekutuan', 'Ibadah Minggu, ibadah keluarga, dan persekutuan sektor yang mempererat kehidupan berjemaat.'],
                    ['book-open', 'Kesaksian', 'Pekabaran Injil serta pembinaan iman bagi anak, remaja, pemuda, kaum dewasa, hingga lanjut usia.'],
                    ['hand-heart', 'Pelayanan kasih', 'Kepedulian sosial, pendidikan, dan pendampingan bagi sesama serta pemeliharaan alam Papua.'],
                ] as [$ikon, $judul, $isi])
                    <article class="border-t border-white/20 pt-6">
                        <i data-lucide="{{ $ikon }}" class="w-7 h-7" style="color: var(--pink)"></i>
                        <h3 class="huruf-judul mt-5 font-bold text-[22px]">{{ $judul }}</h3>
                        <p class="mt-3 text-[15px] leading-relaxed text-white/75">{{ $isi }}</p>
                    </article>
                @endforeach
            @endforelse
        </div>

        @if($wadah->isNotEmpty())
            <div class="mt-16 pt-8 border-t border-white/15 flex flex-col md:flex-row md:items-center gap-5" data-muncul>
                <p class="text-[13px] font-semibold uppercase tracking-[.14em] text-white/60 shrink-0">Pelayanan kategorial</p>
                <ul class="flex flex-wrap gap-2.5">
                    @foreach($wadah as $w)
                        <li class="rounded-full border border-white/25 px-4 py-1.5 text-[14px] text-white/90" title="{{ $w->nama_lengkap }}">{{ $w->nama_wadah }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>

{{-- ===== WILAYAH ===== --}}
@if($wilayahUrut->isNotEmpty())
<section id="wilayah" class="py-20 md:py-28">
    <div class="wadah grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-4" data-muncul>
            <p class="alis">Wilayah pelayanan</p>
            <h2 class="judul-seksi mt-4">Tersebar di {{ $wilayahUrut->count() }} klasis</h2>
            <p class="teks-lead mt-5">{{ $angka($wilayahUrut->sum('jemaat_count')) }} jemaat dihimpun dalam klasis-klasis yang melayani berbagai kabupaten dan kota di Tanah Papua.</p>
            <a href="#kontak" class="mt-8 inline-flex items-center gap-1.5 font-semibold" style="color: var(--merah)">Mencari jemaat terdekat? Hubungi kami <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
        </div>
        <div class="lg:col-span-8" data-muncul>
            <ul class="divide-y border-y" style="border-color: var(--garis)">
                @foreach($wilayahUrut as $k)
                    <li class="grid grid-cols-[minmax(0,1fr)_auto] sm:grid-cols-[minmax(0,14rem)_minmax(0,1fr)_auto] items-center gap-x-5 gap-y-2 py-4" style="border-color: var(--garis)">
                        <div class="min-w-0">
                            <p class="font-semibold truncate">Klasis {{ $k->nama_klasis }}</p>
                            @if($k->pusat_klasis || $k->kabupaten_kota)
                                <p class="text-[13px] truncate" style="color: var(--abu)">{{ $k->pusat_klasis ?: $k->kabupaten_kota }}</p>
                            @endif
                        </div>
                        <div class="order-last col-span-2 sm:order-none sm:col-span-1 h-2.5 rounded-full overflow-hidden" style="background: var(--lembut)">
                            <div class="h-full rounded-full" style="width: {{ round($k->jemaat_count / $maksJemaat * 100) }}%; background: var(--merah)"></div>
                        </div>
                        <p class="text-[15px] whitespace-nowrap tabular-nums text-right"><span class="font-semibold">{{ $k->jemaat_count }}</span> jemaat</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
@endif

{{-- ===== BERITA LAINNYA (sesudah yang tampil di sorotan; disembunyikan bila tidak ada) ===== --}}
@php $lainnya = $posts->slice(5)->take(3); @endphp
@if($lainnya->isNotEmpty())
<section id="berita" class="py-20 md:py-24" style="background: var(--lembut)">
    <div class="wadah">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4" data-muncul>
            <div>
                <p class="alis">Kabar lainnya</p>
                <h2 class="judul-seksi mt-4">Dari jemaat dan sinode</h2>
            </div>
            <a href="{{ route('posts.public.index') }}" class="tautan-panah shrink-0">Semua berita <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
        </div>
        <div class="mt-12 grid gap-8 md:grid-cols-3" data-muncul>
            @foreach($lainnya as $post)
                @include('posts._kartu', ['post' => $post])
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ===== KONTAK ===== --}}
<section id="kontak" class="py-20 md:py-28">
    <div class="wadah grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-5" data-muncul>
            <p class="alis">Kontak</p>
            <h2 class="judul-seksi mt-4">Ada yang ingin ditanyakan?</h2>
            <p class="teks-lead mt-5">Sampaikan pertanyaan, permohonan pelayanan, atau masukan. Sekretariat akan membalas melalui email.</p>
            <dl class="mt-10 space-y-6">
                @foreach([['map-pin', 'Alamat', ($setting->contact_address ?? null) ?: \App\Support\Kop::ALAMAT_SINODE], ['phone', 'Telepon', $setting->contact_phone ?? null], ['mail', 'Email', $setting->contact_email ?? null], ['clock', 'Jam kerja', $setting->work_hours ?? null]] as [$ikon, $label, $nilai])
                    @if($nilai)
                        <div class="flex gap-4">
                            <i data-lucide="{{ $ikon }}" class="w-5 h-5 mt-0.5 shrink-0" style="color: var(--merah)"></i>
                            <div class="min-w-0">
                                <dt class="text-[13px]" style="color: var(--abu)">{{ $label }}</dt>
                                <dd class="whitespace-pre-line [overflow-wrap:anywhere]">{{ $nilai }}</dd>
                            </div>
                        </div>
                    @endif
                @endforeach
            </dl>
        </div>

        <div class="lg:col-span-7" data-muncul>
            <form action="{{ route('contact.store') }}" method="POST" class="rounded-2xl border p-6 sm:p-9 space-y-5 shadow-[0_24px_60px_-32px_rgba(20,18,24,.25)]" style="border-color: var(--garis); border-top: 3px solid var(--merah)">
                @csrf
                @if(session('success'))
                    <div class="alert alert-success !mb-0"><i data-lucide="circle-check" class="w-5 h-5"></i> {{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger !mb-0"><i data-lucide="circle-alert" class="w-5 h-5"></i> {{ session('error') }}</div>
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
                <button type="submit" class="tombol tombol-isi">Kirim pesan <i data-lucide="send" class="w-4 h-4"></i></button>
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
