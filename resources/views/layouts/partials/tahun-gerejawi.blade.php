{{--
    Pita tahun gerejawi: satu tahun penuh (Advent I sampai Advent berikutnya) sebagai sehelai kain yang terbentang.
    Kainnya netral; hanya SATU masa yang berwarna (Tata Gereja Pasal 12): masa sekarang, atau masa yang disentuh.
    Jangan warnai semuanya sekaligus, karena deretan warna terbaca sebagai bendera pelangi.
--}}
@php
    $masa = \App\Support\Tema::tahunGerejawi();
    $liturgis = \App\Support\Tema::LITURGIS;
    $total = array_sum(array_column($masa, 'hari'));
    $kini = collect($masa)->search(fn ($m) => $m['kini']);
    $berikut = $masa[$kini + 1] ?? null;
    $tanggal = fn ($m) => $m['hari'] === 1 ? $m['mulai']->translatedFormat('j F') : $m['mulai']->translatedFormat('j F').' sampai '.$m['selesai']->translatedFormat('j F');

    // Tepi atas dan bawah kain pada posisi x (0..1); kain berombak dan tebalnya tidak rata.
    $L = 1200;
    $tengah = fn ($x) => 78 + 20 * sin($x * 8.2 + .6) + 7 * sin($x * 19);
    $tebal = fn ($x) => 33 + 9 * sin($x * 6.1 + 2) + 4 * sin($x * 23);
    $titik = fn ($x, $s) => round($x * $L, 1).' '.round($tengah($x) + $s * $tebal($x), 1);
    $jalur = function ($a, $b) use ($titik) {
        $n = max(2, (int) ceil(($b - $a) * 90));
        $atas = $bawah = [];
        for ($i = 0; $i <= $n; $i++) {
            $x = $a + ($b - $a) * $i / $n;
            $atas[] = $titik($x, -1);
            array_unshift($bawah, $titik($x + .006 * ($x > 0 && $x < 1 ? 1 : 0), 1));   // sambungan sedikit miring
        }

        return 'M'.implode('L', array_merge($atas, $bawah)).'Z';
    };
    $lewat = 0;
    $bagian = [];
    foreach ($masa as $m) {
        $a = $lewat / $total;
        $lewat += $m['hari'];
        $bagian[] = $m + ['a' => $a, 'b' => $lewat / $total];
    }
    $posisiKini = $bagian[$kini]['a'] + ($masa[$kini]['mulai']->diffInDays(now()->startOfDay()) + .5) / $total;
    // Hari raya yang diberi nama di bawah kain: [nama masa, tulisan, tampil juga di ponsel].
    $tanda = collect([['Natal dan Epifania', 'Natal', true], ['Minggu-minggu Sengsara', 'Sengsara', false], ['Paskah', 'Paskah', true], ['Pentakosta', 'Pentakosta', false], ['Minggu-minggu Trinitas', 'Trinitas', true]])
        ->map(function ($t) use ($bagian) {
            $cocok = collect($bagian)->where('nama', $t[0]);
            $m = $t[0] === 'Minggu-minggu Trinitas' ? $cocok->last() : $cocok->first();

            // Masa Trinitas panjang: namanya ditaruh di tengah agar tidak menabrak Pentakosta.
            return [$m ? ($t[0] === 'Minggu-minggu Trinitas' ? ($m['a'] + $m['b']) / 2 : $m['a']) : null, $t[1], $t[2]];
        })->filter(fn ($t) => $t[0] !== null);
@endphp
<section id="tahun-gerejawi" class="pb-20 md:pb-24 overflow-hidden"
         x-data="{ pilih: {{ $kini }}, masa: @js(collect($masa)->map(fn ($m) => ['nama' => $m['nama'], 'tanggal' => $tanggal($m), 'warna' => $liturgis[$m['warna']][0], 'arti' => $liturgis[$m['warna']][2]])) }">
    <div class="wadah grid gap-x-16 gap-y-4 lg:grid-cols-12">
        <h2 class="huruf-judul text-[26px] sm:text-[32px] lg:col-span-6" data-muncul>Gereja {{ $masa[$kini]['hari'] === 1 ? 'memperingati' : 'berada di masa' }} {{ $masa[$kini]['nama'] }}</h2>
        <div class="lg:col-span-6 max-w-[58ch] text-[16px]" data-muncul style="color: var(--abu)">
            <p>Warna {{ $masa[$kini]['hari'] === 1 ? 'hari' : 'masa' }} ini {{ mb_strtolower($liturgis[$masa[$kini]['warna']][0]) }}, lambang {{ $liturgis[$masa[$kini]['warna']][2] }}. Stola di situs ini ikut berganti mengikuti kalender gerejawi.</p>
            @if($berikut)<p class="mt-3" style="color: var(--abu)">Berikutnya {{ $berikut['nama'] }}, mulai {{ $berikut['mulai']->translatedFormat('j F Y') }}, dengan warna {{ mb_strtolower($liturgis[$berikut['warna']][0]) }}.</p>@endif
        </div>
    </div>

    <div class="relative mt-12" @mouseleave="pilih = {{ $kini }}">
        <svg data-pita viewBox="0 0 {{ $L }} 156" preserveAspectRatio="none" class="block h-[84px] md:h-[112px] w-full" aria-hidden="true">
            <defs>
                <linearGradient id="lipat-kain" x1="0" x2="1" y1="0" y2="0" spreadMethod="reflect">
                    @foreach([0, .07, .13, .22, .29, .38, .47, .55, .62, .71, .8, .88, .94, 1] as $n => $s)
                        <stop offset="{{ $s }}" stop-color="{{ $n % 2 ? '#fff' : '#0a193b' }}" stop-opacity="{{ $n % 2 ? .2 : .17 }}"/>
                    @endforeach
                </linearGradient>
            </defs>
            @foreach($bagian as $n => $m)
                <path d="{{ $jalur($m['a'], $m['b']) }}" style="--w: {{ $liturgis[$m['warna']][1] }}" class="masa-kain{{ $n === $kini ? ' nyala' : '' }}" :class="{ nyala: pilih === {{ $n }} }" @mouseenter="pilih = {{ $n }}" @click="pilih = {{ $n }}"/>
            @endforeach
            <path d="{{ $jalur(0, 1) }}" fill="url(#lipat-kain)" stroke="#c3cad8" stroke-width="1" vector-effect="non-scaling-stroke" pointer-events="none"/>
        </svg>
        <span class="absolute top-0 w-px h-[84px] md:h-[112px]" style="left: {{ round($posisiKini * 100, 2) }}%; background: var(--tinta)" aria-hidden="true"></span>
        <span class="absolute -top-7 whitespace-nowrap text-[15px] font-semibold" style="left: max(1rem, {{ round($posisiKini * 100, 2) }}%); padding-left: .5rem">Hari ini</span>
        <div class="relative h-8 text-[15px]" style="color: var(--abu)" aria-hidden="true">
            @foreach($tanda as [$x, $tulisan, $ponsel])
                <span class="absolute top-1 whitespace-nowrap {{ $ponsel ? '' : 'hidden md:inline' }}" style="left: {{ round($x * 100, 2) }}%">{{ $tulisan }}</span>
            @endforeach
        </div>
    </div>
    <div class="wadah mt-5 min-h-[4.5rem]" aria-hidden="true">
        <p class="huruf-judul text-[21px]" x-text="masa[pilih].nama">{{ $masa[$kini]['nama'] }}</p>
        <p class="mt-1" style="color: var(--abu)" x-text="masa[pilih].tanggal + '. ' + masa[pilih].warna + ': ' + masa[pilih].arti + '.'">{{ $tanggal($masa[$kini]) }}. {{ $liturgis[$masa[$kini]['warna']][0] }}: {{ $liturgis[$masa[$kini]['warna']][2] }}.</p>
    </div>
    <ul class="sr-only">
        @foreach($masa as $m)<li>{{ $m['nama'] }}, {{ $tanggal($m) }}: {{ mb_strtolower($liturgis[$m['warna']][0]) }}</li>@endforeach
    </ul>
</section>
