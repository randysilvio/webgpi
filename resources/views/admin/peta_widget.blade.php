<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Wilayah Pelayanan{{ $satuKlasis ? ' · '.$satuKlasis->nama_klasis : '' }} - GPI Papua</title>
    <link rel="stylesheet" href="{{ asset('aset/leaflet/leaflet-1.9.4.css') }}">
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; color: #0f172a; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        .titik-klasis { position: absolute; left: -5px; top: -5px; width: 10px; height: 10px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 0 0 1px rgba(21,23,28,.55); }
        /* Pin jemaat: bulat penuh = letak sudah dipastikan, berlubang = perkiraan kampung/kota. */
        .pin-jemaat { position: absolute; left: -5px; top: -5px; width: 10px; height: 10px; border-radius: 50%; border: 1.5px solid #15171c; background: #ffd23f; box-shadow: 0 0 0 1px rgba(255,255,255,.85); }
        .pin-jemaat.kira { background: #fff; }
        .swatch { display: inline-block; width: 14px; height: 14px; border-radius: 3px; border: 1px solid rgba(0,0,0,.25); vertical-align: middle; }
        .leaflet-popup-content { font-size: 13px; line-height: 1.5; }
        .leaflet-popup-content ol { margin: 4px 0 0; padding: 0; list-style: none; max-height: 180px; overflow: auto; }
        .leaflet-popup-content li + li { border-top: 1px solid #e2e8f0; margin-top: 4px; padding-top: 4px; }
        .leaflet-popup-content small { display: block; color: #475569; }
        .leaflet-popup-content a { color: #1d4ed8; font-weight: 600; text-decoration: none; }

    @if(! $isPrint)
        /* ---------- Tampilan layar (dasbor / layar penuh) ---------- */
        html, body { height: 100%; overflow: hidden; }
        #map { position: absolute; inset: 0; background: #0d2238; }
        #map.latar-jalan { background: #aad3df; }
        .pilih-latar { display: inline-flex; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.15); overflow: hidden; }
        .pilih-latar button { border: 0; background: none; padding: 7px 12px; font: 600 13px system-ui, sans-serif; color: #475569; cursor: pointer; }
        .pilih-latar button:hover { background: #f1f5f9; }
        .pilih-latar button[aria-pressed="true"] { background: #15171c; color: #fff; }
        .pilih-latar button:focus-visible, .tombol:focus-visible { outline: 2px solid #1d4ed8; outline-offset: -2px; }
        .aksi { position: absolute; top: 10px; right: 10px; z-index: 1000; display: flex; gap: 6px; }
        .tombol { background: #fff; border: 1px solid #cbd5e1; padding: 7px 12px; border-radius: 8px; font-size: 13px; font-weight: 600; color: #0f172a; text-decoration: none; box-shadow: 0 1px 3px rgba(0,0,0,.15); cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
        .tombol:hover { background: #f1f5f9; }
        .menu-cetak { position: relative; }
        .menu-cetak summary { list-style: none; }
        .menu-cetak summary::-webkit-details-marker { display: none; }
        .menu-cetak > div { position: absolute; right: 0; top: calc(100% + 6px); width: 232px; max-height: min(300px, calc(100vh - 70px)); overflow: auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 4px 14px rgba(0,0,0,.2); padding: 4px 0; font-size: 13px; }
        .menu-cetak a { display: block; padding: 7px 12px; color: #0f172a; text-decoration: none; }
        .menu-cetak a:hover, .menu-cetak a:focus-visible { background: #f1f5f9; outline: 0; }
        .menu-cetak b { display: block; padding: 7px 12px 3px; margin-top: 4px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #475569; }
        .legenda { background: rgba(255,255,255,.96); border: 1px solid #cbd5e1; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.15); font-size: 12px; max-width: 300px; }
        .legenda summary { cursor: pointer; padding: 7px 10px; font-weight: 700; list-style: none; }
        .legenda summary::-webkit-details-marker { display: none; }
        .legenda ul { list-style: none; margin: 0; padding: 0 10px 8px; max-height: 180px; overflow: auto; }
        .legenda li { display: flex; align-items: center; gap: 6px; padding: 2px 0; }
        /* Nama klasis tersembunyi; muncul saat kursor di atas warna wilayah atau titik kantornya. */
        .nama-klasis { position: absolute; left: 0; top: 0; transform: translate(-50%, -50%); opacity: 0; pointer-events: none; white-space: nowrap; font: 700 18px/1.2 system-ui, sans-serif; color: #fff; text-shadow: 0 0 2px #000, 0 0 3px #000, 0 1px 5px #000, 0 0 8px rgba(0,0,0,.8); transition: opacity .15s ease-out; }
        .latar-jalan .nama-klasis { color: #15171c; text-shadow: 0 0 2px #fff, 0 0 2px #fff, 0 0 3px #fff, 0 0 4px #fff; }
        .titik-klasis + .nama-klasis { top: 20px; }
        .sorot-klasis .nama-klasis { opacity: 1; }
        @media (prefers-reduced-motion: reduce) { .nama-klasis { transition: none; } }
        @media (max-width: 640px) { .leaflet-container .leaflet-control-attribution { font-size: 10px; } }
        /* Jemaat di layar: warnanya mengikuti klasis. Ukurannya mengikuti jarak pandang, dan disembunyikan saat seluruh Papua terlihat. */
        .titik-klasis { left: -7px; top: -7px; width: 14px; height: 14px; }
        .pin-jemaat { --u: 8px; left: calc(var(--u) / -2); top: calc(var(--u) / -2); width: var(--u); height: var(--u); border: 1px solid #fff; background: var(--warna); box-shadow: none; }
        .pin-jemaat.kira { border: 2px solid var(--warna); background: #fff; }
        .pin-jemaat::after { content: ''; position: absolute; inset: -6px; border-radius: 50%; }
        .pin-jauh .pin-jemaat { --u: 6px; }
        .pin-jauh .pin-jemaat.kira { border-width: 1.5px; }
        .pin-dekat .pin-jemaat { --u: 12px; }
        .pin-dekat .pin-jemaat.kira { border-width: 3px; }
        .pin-sembunyi .pin-jemaat { display: none; }
        .kiri-bawah { position: absolute; left: 10px; bottom: 22px; z-index: 1000; display: flex; flex-direction: column; align-items: flex-start; gap: 6px; max-width: calc(100% - 20px); }
        @media (max-width: 640px) { .kiri-bawah { bottom: 44px; } }
        .legenda .tanda { border-top: 1px solid #e2e8f0; margin-top: 4px; padding-top: 6px; }
        .legenda .tanda + .tanda { border: 0; margin: 0; padding-top: 2px; }
        .legenda svg { flex: none; }
        .saklar input { margin: 0; width: 15px; height: 15px; accent-color: #15171c; }
        .kosong { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); z-index: 1000; background: #fff; padding: 12px 16px; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.2); font-size: 13px; text-align: center; max-width: 320px; }
    @else
        /* ---------- Cetak: F4 mendatar (33 x 21,59 cm), margin kiri 4 cm, sisi lain 3 cm ---------- */
        @page { size: 33cm 21.59cm; margin: 3cm 3cm 3cm 4cm; }
        body { background: #e2e8f0; font-family: 'Times New Roman', Times, serif; }
        .alat { position: sticky; top: 0; z-index: 2000; background: #0f172a; color: #fff; padding: 10px 16px; display: flex; gap: 12px; align-items: center; font: 14px system-ui, sans-serif; }
        .alat button { background: #fff; color: #0f172a; border: 0; border-radius: 6px; padding: 7px 14px; font-weight: 700; cursor: pointer; }
        .kertas { width: 33cm; min-height: 21.59cm; margin: 20px auto; background: #fff; padding: 3cm 3cm 3cm 4cm; box-shadow: 0 2px 10px rgba(0,0,0,.2); }
        /* Kepala mendatar: kop di kiri, judul peta di kanan, agar lebar kertas terpakai dan peta bisa lebih tinggi. */
        .kepala { display: flex; align-items: center; gap: .45cm; min-height: 2.5cm; padding-bottom: .25cm; margin-bottom: .3cm; border-bottom: 3px double #000; color: #000; line-height: 1.22; }
        .kepala img { width: 2.1cm; height: auto; flex: none; }
        .kop { flex: 1; }
        .kop b { display: block; text-transform: uppercase; }
        .kop .gereja { font-size: 14pt; }
        .kop .anggota { font-size: 8pt; }
        .kop .badan { font-size: 12pt; margin-top: 1px; }
        .kop span { display: block; font-size: 9.5pt; }
        .judul { flex: none; max-width: 10cm; margin: 0; padding-left: .5cm; border-left: 1px solid #000; text-align: right; }
        .judul b { display: block; font-size: 17pt; line-height: 1.1; }
        .judul span { display: block; font-size: 11pt; margin-top: 4px; }
        .isi { display: flex; gap: .5cm; align-items: flex-start; }
        .bingkai { position: relative; flex: none; }
        #map { width: 15.2cm; height: 12.2cm; border: 1px solid #000; background: #fff; }
        .utara { position: absolute; right: .3cm; top: .3cm; z-index: 1000; width: .8cm; height: 1.2cm; }
        .leaflet-control-scale-line { background: #fff; border: 1px solid #000; border-top: 0; color: #000; font: 9pt 'Times New Roman', Times, serif; text-shadow: none; }
        .daftar { flex: 1; min-height: 12.2cm; display: flex; flex-direction: column; gap: .4cm; font-size: 11pt; color: #000; }
        .daftar table { width: 100%; border-collapse: collapse; }
        .daftar thead { display: table-header-group; }
        .daftar tr { break-inside: avoid; }
        .daftar th, .daftar td { border: 1px solid #000; height: var(--baris); padding: 1px 7px; text-align: left; vertical-align: middle; }
        .daftar th { background: #f1f5f9; }
        .daftar .swatch { width: 1cm; height: calc(var(--baris) * .5); border-radius: 2px; }
        .daftar td.angka, .daftar th.angka { text-align: center; }
        .daftar .jumlah td { font-weight: bold; }
        .keterangan { margin-top: auto; border: 1px solid #000; padding: .2cm .3cm .25cm; font-size: 10pt; break-inside: avoid; }
        .keterangan b { display: block; margin-bottom: 3px; }
        .butir div { display: flex; align-items: center; gap: .3cm; line-height: 1.55; }
        .keterangan svg { flex: none; width: .9cm; height: .4cm; }
        .letak { margin: 0; break-inside: avoid; }
        .letak figcaption { font-weight: bold; margin-bottom: 3px; }
        #sisipan { width: 100%; height: 6cm; border: 1px solid #000; background: #fff; }
        /* Cetakan satu klasis: daftar jemaat bernomor, lalu letak klasis dan keterangan berdampingan di bawahnya. */
        .padat th, .padat td { padding-top: 0; padding-bottom: 0; line-height: 1.05; }
        .butir { display: grid; grid-template-columns: 1fr 1fr; column-gap: .3cm; }
        .padat .keterangan { font-size: 9pt; padding: .12cm .25cm; }
        .padat .butir { grid-template-columns: auto auto; }
        .padat .butir div { line-height: 1.4; gap: .15cm; white-space: nowrap; }
        .rinci .butir { display: block; }
        .rinci { gap: .3cm; }
        .rinci table { table-layout: fixed; }
        .rinci th:nth-child(2) { width: 52%; }
        .rinci td { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
        .rinci th, .rinci td { padding: 0 6px; line-height: 1.1; }
        .rinci .no { width: .85cm; text-align: center; }
        .rinci .kaki { margin-top: auto; display: flex; gap: .3cm; align-items: stretch; break-inside: avoid; }
        .rinci .letak { flex: 0 0 4.6cm; font-size: 9.5pt; }
        .rinci #sisipan { height: 3.1cm; }
        .rinci .keterangan { flex: 1; margin: 0; font-size: 9pt; padding: .12cm .2cm; }
        .rinci .butir div { line-height: 1.35; gap: .2cm; }
        .nomor-jemaat { position: absolute; left: -9px; top: -7px; width: 18px; height: 14px; border-radius: 7px; background: #fff; border: 1px solid #000; font: bold 10px/12px 'Times New Roman', Times, serif; color: #000; text-align: center; }
        .pin-jemaat.kecil { left: -3px; top: -3px; width: 6px; height: 6px; border-width: 1px; box-shadow: none; }
        @media print {
            body { background: #fff; }
            .alat { display: none; }
            .kertas { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
    @endif
    </style>
</head>
<body>
@if($isPrint)
    <div class="alat">
        <button type="button" onclick="window.print()">Cetak</button>
        <span id="status">Menyiapkan peta…</span>
        @if($satuKlasis)
            <a href="{{ route('admin.dashboard.peta_widget', array_filter(['print' => 1, 'klasis' => $satuKlasis->id, 'lingkup' => $papuaUtuh ? null : 'papua'])) }}" style="color:#fff">{{ $papuaUtuh ? 'Ganti ke wilayah klasis saja' : 'Ganti ke peta Papua utuh' }}</a>
        @endif
        <span style="margin-left:auto; opacity:.7">Kertas F4 mendatar</span>
    </div>
    <div class="kertas">
        <div class="kepala">
            @if($kop['logo'])<img src="{{ $kop['logo'] }}" alt="Logo GPI Papua">@endif
            <div class="kop">
                <b class="gereja">{{ $kop['gereja'] }}</b>
                <b class="anggota">{{ $kop['keanggotaan'] ?? \App\Support\Kop::KEANGGOTAAN }}</b>
                <b class="badan">{{ $kop['badan'] }}</b>
                @if(! empty($kop['sub']))<b class="badan">{{ $kop['sub'] }}</b>@endif
                @if(! empty($kop['alamat']))<span>{{ $kop['alamat'] }}</span>@endif
                @if(! empty($kop['kontak']))<span>{{ $kop['kontak'] }}</span>@endif
            </div>
            <div class="judul">
                <b>Peta Wilayah Pelayanan</b>
                <span>{{ $satuKlasis ? $satuKlasis->nama_klasis : ($kop['badan'] === 'Majelis Pekerja Sinode' ? count($petaKlasis).' klasis, '.collect($petaKlasis)->sum('jemaat').' jemaat' : preg_replace('/^Majelis Pekerja /', '', $kop['badan'])) }}</span>
                @if($satuKlasis)<span>{{ $satuKlasis->pusat_klasis ? 'Pusat '.$satuKlasis->pusat_klasis.', ' : '' }}{{ $petaKlasis[0]['jemaat'] }} jemaat</span>@endif
                <span>{{ now()->translatedFormat('d F Y') }}</span>
            </div>
        </div>
        <div class="isi">
            <div class="bingkai">
                <div id="map"></div>
                <svg class="utara" viewBox="0 0 28 42" aria-label="Arah utara"><text x="14" y="11" text-anchor="middle" font-size="12" font-weight="bold" font-family="Times New Roman, serif">U</text><path d="M14 14 22 40 14 34Z" fill="#000"/><path d="M14 14 6 40 14 34Z" fill="#fff" stroke="#000" stroke-linejoin="round"/></svg>
            </div>
            {{-- Baris dilonggarkan bila klasis sedikit dan dirapatkan bila banyak, supaya kolom kanan setinggi peta. --}}
            @php
                $pin = $satuKlasis ? $petaKlasis[0]['pin'] : [];
                $adaPin = collect($petaKlasis)->flatMap(fn ($k) => $k['pin'])->contains(fn ($j) => $j['lat'] !== null);
                $baris = $satuKlasis ? max(.34, min(.62, 7.9 / (count($pin) + 1))) : max(.36, min(1.05, 9.1 / (count($petaKlasis) + 2)));
            @endphp
            <div class="daftar {{ $satuKlasis ? 'rinci' : ($baris < .5 ? 'padat' : '') }}" style="--baris: {{ round($baris, 2) }}cm; font-size: {{ round(max(8.5, min(11, $baris * 23)), 1) }}pt">
                @if($satuKlasis)
                <table>
                    <thead><tr><th class="no">No.</th><th>Jemaat</th><th>Lokasi</th></tr></thead>
                    <tbody>
                    @forelse($pin as $j)
                        <tr>
                            <td class="no">{{ $j['no'] }}</td>
                            <td>{{ preg_replace('/^Jemaat\s+/i', '', $j['nama']) }}{{ $j['lat'] === null ? ' *' : '' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit(preg_replace('/,\s*Kab(upaten|\.)?\s+.*$/i', '', (string) $j['alamat']) ?: '–', 60) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="text-align:center">Belum ada data jemaat.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                @else
                <table>
                    <thead><tr><th class="angka">Warna</th><th>Klasis</th><th>Pusat</th><th class="angka">Jemaat</th></tr></thead>
                    <tbody>
                    @forelse($petaKlasis as $k)
                        <tr>
                            <td class="angka"><span class="swatch" style="background: {{ $k['warna'] }}"></span></td>
                            <td>{{ preg_replace('/^Klasis\s+/i', '', $k['nama']) }}</td>
                            <td>{{ $k['pusat'] ?: '–' }}</td>
                            <td class="angka">{{ $k['jemaat'] ?? '–' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align:center">Belum ada data klasis.</td></tr>
                    @endforelse
                    @if(count($petaKlasis) > 1)
                        <tr class="jumlah"><td colspan="3">Jumlah ({{ count($petaKlasis) }} klasis)</td><td class="angka">{{ collect($petaKlasis)->sum('jemaat') }}</td></tr>
                    @endif
                    </tbody>
                </table>
                @endif
                <div class="{{ $satuKlasis ? 'kaki' : '' }}" @if(! $satuKlasis) style="margin-top:auto" @endif>
                @if($satuKlasis && ! $papuaUtuh)
                    <figure class="letak"><figcaption>Letak di Tanah Papua</figcaption><div id="sisipan"></div></figure>
                @endif
                <div class="keterangan">
                    <b>Keterangan</b>
                    <div class="butir">
                    <div><svg viewBox="0 0 36 16"><circle cx="18" cy="8" r="6.5" fill="#fff" stroke="#000"/><circle cx="18" cy="8" r="3.6"/></svg> Kantor klasis{{ $satuKlasis && $satuKlasis->titik_perkiraan ? ' (perkiraan)' : '' }}</div>
                    @if($adaPin)
                        <div><svg viewBox="0 0 36 16"><circle cx="18" cy="8" r="4" fill="#ffd23f" stroke="#000"/></svg> Jemaat</div>
                        <div><svg viewBox="0 0 36 16"><circle cx="18" cy="8" r="4" fill="#fff" stroke="#000"/></svg> Jemaat, letak perkiraan</div>
                    @endif
                    <div><svg viewBox="0 0 36 16"><rect x="1" y="1" width="34" height="14" fill="#eceae4" stroke="#8a8f98"/></svg> {{ $satuKlasis ? 'Di luar wilayah klasis ini' : 'Belum masuk wilayah klasis' }}</div>
                    <div><svg viewBox="0 0 36 16"><path d="M1 8h34" stroke="#8a8f98" stroke-width="1.5"/></svg> Batas kabupaten (GADM)</div>
                    @if(collect($pin)->contains(fn ($j) => $j['lat'] === null))<div><span style="width:.9cm;text-align:center">*</span> Belum ditandai di peta</div>@endif
                    </div>
                </div>
                </div>
            </div>
        </div>
    </div>
@else
    <div id="map"></div>
    <div class="aksi">
        <div class="pilih-latar" role="group" aria-label="Latar peta">
            <button type="button" data-latar="satelit" aria-pressed="true">Satelit</button>
            <button type="button" data-latar="jalan" aria-pressed="false">Jalan</button>
        </div>
        @php $cetak = fn (array $q) => route('admin.dashboard.peta_widget', ['print' => 1] + $q); @endphp
        <details class="menu-cetak">
            <summary class="tombol">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak
            </summary>
            <div>
                @if($satuKlasis)
                    <a href="{{ $cetak(['klasis' => $satuKlasis->id]) }}" target="_blank" rel="noopener">Wilayah klasis saja</a>
                    <a href="{{ $cetak(['klasis' => $satuKlasis->id, 'lingkup' => 'papua']) }}" target="_blank" rel="noopener">Di peta Papua utuh</a>
                @else
                    <a href="{{ $cetak([]) }}" target="_blank" rel="noopener">Seluruh Papua</a>
                    @if($petaKlasis)
                        <b>Satu klasis saja</b>
                        @foreach($petaKlasis as $k)
                            <a href="{{ $cetak(['klasis' => $k['id']]) }}" target="_blank" rel="noopener">{{ $k['nama'] }}</a>
                        @endforeach
                    @endif
                @endif
            </div>
        </details>
    </div>
    @if(count($petaKlasis) > 1)
        @php $jemaatDiPeta = collect($petaKlasis)->flatMap(fn ($k) => $k['pin'])->contains(fn ($j) => $j['lat'] !== null); @endphp
        <div class="kiri-bawah">
        @if($jemaatDiPeta)
            <label class="tombol saklar"><input type="checkbox" id="saklar-jemaat"> Tampilkan jemaat</label>
        @endif
        <details class="legenda" id="legenda">
            <summary>Daftar klasis ({{ count($petaKlasis) }})</summary>
            <ul>
                @foreach($petaKlasis as $k)
                    <li><span class="swatch" style="background: {{ $k['warna'] }}"></span> {{ $k['nama'] }}</li>
                @endforeach
                @if($jemaatDiPeta)
                    <li class="tanda"><svg width="14" height="14"><circle cx="7" cy="7" r="5.5" fill="#475569" stroke="#fff" stroke-width="2"/><circle cx="7" cy="7" r="6.5" fill="none" stroke="#15171c" stroke-opacity=".55"/></svg> Kantor klasis</li>
                    <li class="tanda"><svg width="14" height="14"><circle cx="7" cy="7" r="4.5" fill="#475569"/></svg> Jemaat</li>
                    <li class="tanda"><svg width="14" height="14"><circle cx="7" cy="7" r="3.5" fill="#fff" stroke="#475569" stroke-width="2"/></svg> Jemaat, letak perkiraan</li>
                @endif
            </ul>
        </details>
        </div>
    @endif
    @php $belumDitandai = collect($petaKlasis)->every(fn ($k) => $k['lat'] === null && ! $k['arsiran'] && ! $k['kabupaten']); @endphp
    @if($belumDitandai)
        <div class="kosong">
            Wilayah klasis belum ditandai di peta.
            @if(collect($petaKlasis)->first()['atur'] ?? false)
                <br>Buka <b>Klasis → Ubah</b>, lalu tandai titik kantor, pilih kabupaten, atau arsir sendiri.
            @endif
        </div>
    @endif
@endif

<script src="{{ asset('aset/leaflet/leaflet-1.9.4.js') }}"></script>
<script>
(function () {
    const CETAK = @json($isPrint);
    const PAPUA_UTUH = @json($papuaUtuh);
    const data = @json($petaKlasis);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const rata = (s) => String(s || '').toUpperCase().replace(/^(KABUPATEN|KAB\.?|KOTA)\s+/, '').replace(/[^A-Z]/g, '');

    const map = L.map('map', { zoomSnap: CETAK ? 0 : 0.25, zoomControl: ! CETAK, attributionControl: ! CETAK, center: [-4.2, 137.5], zoom: 6 });
    if (! CETAK) map.attributionControl.setPrefix(false);

    // Latar peta hanya di layar. Cetakan digambar dari garis wilayah saja: tajam, hemat tinta, tanpa menunggu jaringan luar.
    const LATAR = {
        satelit: L.tileLayer('https://tiles.maps.eox.at/wmts/1.0.0/s2cloudless-2025_3857/default/g/{z}/{y}/{x}.jpg', { maxNativeZoom: 14, maxZoom: 18,
            attribution: '<a href="https://s2maps.eu" target="_blank" rel="noopener">Sentinel-2 cloudless</a> by EOX IT Services GmbH (Contains modified Copernicus Sentinel data 2025)' }),
        jalan: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }),
    };
    let latar = 'satelit';
    let lapisKab = null;

    const sorot = L.featureGroup().addTo(map); // semua tanda klasis, untuk menyesuaikan pandangan
    const popup = (k) => `<b>${esc(k.nama)}</b>` + (k.pusat ? `<br>Pusat: ${esc(k.pusat)}` : '')
        + (k.jemaat !== null ? `<br>${k.jemaat} jemaat` : '')
        + `<br><a href="${k.lihat}" target="_top">Lihat klasis</a>` + (k.atur ? ` · <a href="${k.atur}" target="_top">Atur wilayah</a>` : '');
    // Di atas foto satelit garis tepi putih; di peta jalan dan cetakan garis tepi sewarna wilayahnya.
    const gaya = (k) => CETAK ? { color: '#000', weight: .8, opacity: .85, fillColor: k.warna, fillOpacity: 1 }
        : latar === 'satelit' ? { color: '#fff', weight: 1.5, opacity: .95, fillColor: k.warna, fillOpacity: .62 }
        : { color: k.warna, weight: 2, opacity: .9, fillColor: k.warna, fillOpacity: .4 };
    const gayaKab = () => CETAK ? { color: '#8a8f98', weight: .5, opacity: 1, fillColor: '#eceae4', fillOpacity: 1 }
        : latar === 'satelit' ? { color: '#fff', weight: 1, opacity: .4, dashArray: '3', fillOpacity: 0 }
        : { color: '#64748b', weight: 1, opacity: .7, dashArray: '3', fillOpacity: 0 };

    const pasangLatar = (nama) => {
        latar = nama;
        Object.entries(LATAR).forEach(([n, l]) => n === nama ? l.addTo(map) : l.remove());
        map.getContainer().classList.toggle('latar-jalan', nama === 'jalan');
        document.querySelectorAll('[data-latar]').forEach(b => b.setAttribute('aria-pressed', b.dataset.latar === nama));
        data.forEach(k => k.arsiran && k.lapis?.setStyle(gaya(k)));
        lapisKab?.setStyle(lapisKab.options.style);
    };
    if (! CETAK) {
        const ingat = (n) => { try { localStorage.setItem('latar-peta', n); } catch (e) { /* penyimpanan ditutup */ } };
        let awal = null;
        try { awal = localStorage.getItem('latar-peta'); } catch (e) { /* penyimpanan ditutup */ }
        document.querySelectorAll('[data-latar]').forEach(b => b.addEventListener('click', () => { pasangLatar(b.dataset.latar); ingat(b.dataset.latar); }));
        // Foto satelit tidak terjangkau sama sekali: pindah ke peta jalan.
        let dapat = false, gagal = 0;
        LATAR.satelit.on('tileload', () => { dapat = true; }).on('tileerror', () => { if (! dapat && ++gagal === 4 && latar === 'satelit') pasangLatar('jalan'); });
        pasangLatar(awal === 'jalan' ? 'jalan' : 'satelit');
    }

    // Titik kantor dan nama klasis; nama hanya ada di layar, cetakan dibaca lewat warna pada daftar.
    const ikonNama = (k, titik) => L.divIcon({ className: '', iconSize: [0, 0],
        html: (titik ? `<div class="titik-klasis" style="background:${k.warna}"></div>` : '') + (CETAK ? '' : `<div class="nama-klasis">${esc(k.nama)}</div>`) });
    const sorotNama = (k, ya) => {
        if (! k.tanda) return;
        k.tanda.getElement()?.classList.toggle('sorot-klasis', ya);
        k.tanda.setZIndexOffset(ya ? 5000 : 1000);
    };
    const ikutiKursor = (l, k) => { if (! CETAK) l.on('mouseover', () => sorotNama(k, true)).on('mouseout', () => sorotNama(k, false)); };

    // 1. Arsiran wilayah yang ditandai sendiri (kabupaten terpilih / bidang gambar).
    data.forEach(k => {
        if (! k.arsiran) return;
        k.lapis = L.geoJSON(k.arsiran, { style: () => gaya(k) }).bindPopup(popup(k));
        ikutiKursor(k.lapis, k);
        k.lapis.addTo(map); sorot.addLayer(k.lapis);
    });

    // 2. Titik kantor klasis (namanya muncul saat disorot).
    data.forEach(k => {
        if (k.lat === null || k.lng === null) return;
        const m = L.marker([k.lat, k.lng], { icon: ikonNama(k, true), zIndexOffset: 1000 }).bindPopup(popup(k)).addTo(map);
        k.tanda = m;
        ikutiKursor(m, k);
        sorot.addLayer(m);
    });

    // 2b. Pin jemaat. Jemaat yang titiknya sama digabung dalam satu pin.
    const titikJemaat = [];
    data.forEach(k => k.pin.forEach(j => {
        if (j.lat === null) return;
        const sama = titikJemaat.find(t => t.lat === j.lat && t.lng === j.lng);
        sama ? sama.isi.push(j) : titikJemaat.push({ lat: j.lat, lng: j.lng, isi: [j], warna: k.warna });
    }));
    const popupJemaat = (t) => '<ol>' + t.isi.map(j => `<li><b>${esc(j.nama)}</b>` + (j.alamat ? `<small>${esc(j.alamat)}</small>` : '')
        + (j.perkiraan ? '<small>Letak perkiraan, belum dipastikan</small>' : '') + `<a href="${j.lihat}" target="_top">Lihat jemaat</a></li>`).join('') + '</ol>';
    titikJemaat.forEach(t => {
        const kira = t.isi.every(j => j.perkiraan) ? ' kira' : '';
        const kecil = CETAK ? ' kecil' : '';
        const m = L.marker([t.lat, t.lng], { icon: L.divIcon({ className: '', iconSize: [0, 0], html: `<div class="pin-jemaat${kira}${kecil}" style="--warna:${t.warna}"></div>` }), zIndexOffset: 500 }).addTo(map);
        if (! CETAK) m.bindPopup(popupJemaat(t)).bindTooltip(t.isi.map(j => esc(j.nama)).join('<br>'), { direction: 'top', offset: [0, -6] });
        sorot.addLayer(m);
    });

    // Di layar, jemaat baru tampil setelah peta diperbesar dari pandangan awal; saklar mengubahnya untuk jarak pandang itu saja.
    const saklar = document.getElementById('saklar-jemaat');
    const tampil = { jauh: data.length === 1, dekat: true };
    let ambang = 7.5;
    const aturJemaat = () => {
        if (CETAK) return;
        const z = map.getZoom(), jarak = z < ambang ? 'jauh' : 'dekat', kelas = map.getContainer().classList;
        kelas.toggle('pin-sembunyi', ! tampil[jarak]);
        kelas.toggle('pin-jauh', jarak === 'jauh' && data.length > 1);
        kelas.toggle('pin-dekat', z >= 10);
        if (saklar) saklar.checked = tampil[jarak];
    };
    map.on('zoomend', aturJemaat);
    saklar?.addEventListener('change', () => { tampil[map.getZoom() < ambang ? 'jauh' : 'dekat'] = saklar.checked; aturJemaat(); });

    // Nomor jemaat di cetakan satu klasis: nomor yang berdesakan digeser menjauh dan dihubungkan garis ke titiknya.
    const nomori = () => {
        const ukuran = map.getSize();
        const label = titikJemaat.flatMap(t => t.isi.map((j, i) => {
            const p = map.latLngToLayerPoint([t.lat, t.lng]);
            return { no: j.no, asal: p, x: p.x + 12 * Math.cos(i * 2.4 - .8), y: p.y + 12 * Math.sin(i * 2.4 - .8) };
        }));
        const kantor = data.filter(k => k.lat !== null && k.lng !== null).map(k => map.latLngToLayerPoint([k.lat, k.lng]));
        const halangan = [...label.map(l => ({ p: l.asal, r: 11 })), ...kantor.map(p => ({ p, r: 14 }))];
        const kiriAtas = map.containerPointToLayerPoint([0, 0]);
        const jepit = (n, a, b) => Math.min(Math.max(n, a), b);
        for (let putaran = 0, geser = true; geser && putaran < 600; putaran++) {
            geser = false;
            label.forEach((a, i) => {
                label.slice(i + 1).forEach(b => {
                    const dx = b.x - a.x, dy = (b.y - a.y) * 1.25, d = Math.hypot(dx, dy);
                    if (d >= 20) return;
                    const [ux, uy] = d > .01 ? [dx / d, dy / d] : [Math.cos(i), Math.sin(i)], s = (20 - d) / 2 + .1;
                    a.x -= ux * s; a.y -= uy * s; b.x += ux * s; b.y += uy * s; geser = true;
                });
                halangan.forEach(h => {
                    const dx = a.x - h.p.x, dy = a.y - h.p.y, d = Math.hypot(dx, dy);
                    if (d >= h.r) return;
                    const [ux, uy] = d > .01 ? [dx / d, dy / d] : [Math.cos(i), Math.sin(i)];
                    a.x += ux * (h.r - d + .1); a.y += uy * (h.r - d + .1); geser = true;
                });
                a.x = jepit(a.x, kiriAtas.x + 12, kiriAtas.x + ukuran.x - 12);
                a.y = jepit(a.y, kiriAtas.y + 10, kiriAtas.y + ukuran.y - 10);
            });
        }
        label.forEach(l => {
            const ke = map.layerPointToLatLng([l.x, l.y]);
            if (Math.hypot(l.x - l.asal.x, l.y - l.asal.y) > 15) {
                L.polyline([map.layerPointToLatLng(l.asal), ke], { color: '#000', weight: .7, interactive: false }).addTo(map);
            }
            L.marker(ke, { interactive: false, zIndexOffset: 2000, icon: L.divIcon({ className: '', iconSize: [0, 0], html: `<div class="nomor-jemaat">${l.no}</div>` }) }).addTo(map);
        });
    };

    // 3. Batas kabupaten + cadangan pewarnaan bagi klasis yang belum diarsir (nama kabupaten_kota).
    const kab = fetch(@json(asset('peta/papua-kab.geojson')))
        .then(r => { if (! r.ok) throw new Error('peta ' + r.status); return r.json(); })
        .then(geo => {
            const cadangan = data.filter(k => ! k.arsiran && k.kabupaten);
            lapisKab = L.geoJSON(geo, {
                smoothFactor: CETAK ? .3 : 1,
                style: (f) => {
                    const nama = rata(f.properties.NAME_2);
                    const k = cadangan.find(c => { const d = rata(c.kabupaten); return d && nama && (nama.includes(d) || d.includes(nama)); });
                    return k ? gaya(k) : gayaKab();
                },
                onEachFeature: (f, l) => {
                    const nama = rata(f.properties.NAME_2);
                    const k = cadangan.find(c => { const d = rata(c.kabupaten); return d && nama && (nama.includes(d) || d.includes(nama)); });
                    if (k) { l.bindPopup(popup(k)); ikutiKursor(l, k); if (! k.lapis) { k.lapis = l; sorot.addLayer(l); } }
                },
            }).addTo(map);
            lapisKab.bringToBack();
            if (CETAK) data.forEach(k => k.lapis?.bringToFront()); // garis tepi klasis utuh di atas batas kabupaten
            return geo;
        })
        .catch(() => null); // batas kabupaten gagal dimuat: arsiran dan titik klasis tetap tampil

    // 4. Nama di tengah arsiran untuk klasis yang tidak punya titik kantor (layar saja, muncul saat disorot).
    const namaArsiran = () => data.forEach(k => {
        if (CETAK || k.lat !== null || ! k.lapis) return;
        k.tanda = L.marker(k.lapis.getBounds().getCenter(), { icon: ikonNama(k, false), interactive: false, zIndexOffset: 1000 }).addTo(map);
    });

    const pas = () => {
        // Cetakan seluruh klasis menampilkan Papua utuh, termasuk wilayah yang belum diwarnai.
        if (CETAK && lapisKab && PAPUA_UTUH) {
            const semua = lapisKab.getBounds();
            if (sorot.getLayers().length) semua.extend(sorot.getBounds());
            map.fitBounds(semua, { padding: [12, 12], animate: false });
            return;
        }
        if (sorot.getLayers().length) map.fitBounds(sorot.getBounds(), { padding: CETAK ? [20, 20] : [40, 40], maxZoom: data.length === 1 ? 10 : 9, animate: false });
        ambang = Math.max(7.5, map.getZoom() + .75);
        aturJemaat();
    };
    pas();

    // Cetakan satu klasis: peta kecil Papua yang menunjukkan letak klasis itu.
    const gambarSisipan = (geo) => {
        const wadah = document.getElementById('sisipan');
        if (! wadah) return;
        if (! geo || ! sorot.getLayers().length) { wadah.parentElement.remove(); return; }
        const kecil = L.map(wadah, { zoomSnap: 0, zoomControl: false, attributionControl: false, dragging: false, scrollWheelZoom: false, doubleClickZoom: false });
        const tanah = L.geoJSON(geo, { interactive: false, style: { color: '#b4b7bd', weight: .4, fillColor: '#eceae4', fillOpacity: 1 } });
        kecil.fitBounds(tanah.getBounds(), { padding: [4, 4], animate: false });
        tanah.addTo(kecil);
        L.rectangle(map.getBounds(), { interactive: false, color: '#c8102e', weight: 1.5, fill: false }).addTo(kecil);
    };

    kab.then((geo) => {
        namaArsiran();
        pas();
        if (! CETAK) return;
        L.control.scale({ imperial: false, maxWidth: 110 }).addTo(map);
        if (! PAPUA_UTUH) nomori();
        gambarSisipan(geo);
        const status = document.getElementById('status');
        if (! geo) { status.textContent = 'Garis wilayah gagal dimuat. Muat ulang halaman sebelum mencetak.'; return; }
        // Cetak otomatis setelah kop dan peta siap.
        const cetak = () => { status.textContent = 'Siap dicetak.'; setTimeout(() => window.print(), 300); };
        document.readyState === 'complete' ? cetak() : window.addEventListener('load', cetak, { once: true });
    });
})();
</script>
</body>
</html>
