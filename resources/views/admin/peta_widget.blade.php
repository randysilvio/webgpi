<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Wilayah Pelayanan{{ $satuKlasis ? ' · '.$satuKlasis->nama_klasis : '' }} - GPI Papua</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; color: #0f172a; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        .pin { width: 26px; height: 26px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 1px 4px rgba(0,0,0,.45); color: #fff; font: 700 11px/22px system-ui, sans-serif; text-align: center; }
        .label-angka { font: 700 12px system-ui, sans-serif; color: #0f172a; background: rgba(255,255,255,.9); border: 1px solid #334155; border-radius: 999px; width: 22px; height: 22px; line-height: 20px; text-align: center; }
        .label-kab { background: transparent; border: 0; box-shadow: none; color: #475569; font: 600 10px system-ui, sans-serif; text-transform: uppercase; letter-spacing: .5px; text-shadow: 0 0 3px #fff, 0 0 3px #fff; }
        .label-kab::before { display: none; }
        .swatch { display: inline-block; width: 14px; height: 14px; border-radius: 3px; border: 1px solid rgba(0,0,0,.25); vertical-align: middle; }
        .leaflet-popup-content { font-size: 13px; line-height: 1.5; }
        .leaflet-popup-content a { color: #1d4ed8; font-weight: 600; text-decoration: none; }

    @if(! $isPrint)
        /* ---------- Tampilan layar (dasbor / layar penuh) ---------- */
        html, body { height: 100%; overflow: hidden; }
        #map { position: absolute; inset: 0; background: #eef2f6; }
        .aksi { position: absolute; top: 10px; right: 10px; z-index: 1000; display: flex; gap: 6px; }
        .tombol { background: #fff; border: 1px solid #cbd5e1; padding: 7px 12px; border-radius: 8px; font-size: 13px; font-weight: 600; color: #0f172a; text-decoration: none; box-shadow: 0 1px 3px rgba(0,0,0,.15); cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
        .tombol:hover { background: #f1f5f9; }
        .legenda { position: absolute; left: 10px; bottom: 22px; z-index: 1000; background: rgba(255,255,255,.96); border: 1px solid #cbd5e1; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.15); font-size: 12px; max-width: min(300px, calc(100% - 20px)); }
        .legenda summary { cursor: pointer; padding: 7px 10px; font-weight: 700; list-style: none; }
        .legenda summary::-webkit-details-marker { display: none; }
        .legenda ul { list-style: none; margin: 0; padding: 0 10px 8px; max-height: 180px; overflow: auto; }
        .legenda li { display: flex; align-items: center; gap: 6px; padding: 2px 0; }
        .kosong { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); z-index: 1000; background: #fff; padding: 12px 16px; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.2); font-size: 13px; text-align: center; max-width: 320px; }
    @else
        /* ---------- Cetak: F4 mendatar (33 x 21,59 cm), margin kiri 4 cm, sisi lain 3 cm ---------- */
        @page { size: 33cm 21.59cm; margin: 3cm 3cm 3cm 4cm; }
        body { background: #e2e8f0; font-family: 'Times New Roman', Times, serif; }
        .alat { position: sticky; top: 0; z-index: 2000; background: #0f172a; color: #fff; padding: 10px 16px; display: flex; gap: 12px; align-items: center; font: 14px system-ui, sans-serif; }
        .alat button { background: #fff; color: #0f172a; border: 0; border-radius: 6px; padding: 7px 14px; font-weight: 700; cursor: pointer; }
        .kertas { width: 33cm; min-height: 21.59cm; margin: 20px auto; background: #fff; padding: 3cm 3cm 3cm 4cm; box-shadow: 0 2px 10px rgba(0,0,0,.2); }
        .judul { text-align: center; font-weight: bold; text-transform: uppercase; font-size: 13pt; margin: 0 0 8px; }
        .judul small { display: block; font-size: 11pt; }
        .isi { display: flex; gap: .5cm; align-items: flex-start; }
        #map { width: 17cm; height: 10.6cm; border: 1px solid #000; background: #eef2f6; flex: none; }
        .daftar { flex: 1; font-size: 9.5pt; }
        .daftar table { width: 100%; border-collapse: collapse; }
        .daftar th, .daftar td { border: 1px solid #000; padding: 2px 4px; text-align: left; vertical-align: middle; }
        .daftar th { background: #f1f5f9; font-size: 9pt; }
        .daftar td.angka, .daftar th.angka { text-align: center; }
        .catatan { margin-top: 6px; font-size: 8.5pt; font-style: italic; }
        .leaflet-control-container { display: none; }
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
        <span style="margin-left:auto; opacity:.7">Kertas F4 mendatar</span>
    </div>
    <div class="kertas">
        <x-kop-surat :kop="$kop" ukuran="kecil" />
        <p class="judul">Peta Wilayah Pelayanan
            <small>{{ $satuKlasis ? $satuKlasis->nama_klasis : ($kop['badan'] === 'Majelis Pekerja Sinode' ? 'Gereja Protestan Indonesia di Papua' : preg_replace('/^Majelis Pekerja /', '', $kop['badan'])) }}</small>
        </p>
        <div class="isi">
            <div id="map"></div>
            <div class="daftar">
                <table>
                    <thead><tr><th class="angka">No</th><th class="angka">Warna</th><th>Klasis</th><th>Pusat</th><th class="angka">Jemaat</th></tr></thead>
                    <tbody>
                    @forelse($petaKlasis as $k)
                        <tr>
                            <td class="angka">{{ $k['no'] }}</td>
                            <td class="angka"><span class="swatch" style="background: {{ $k['warna'] }}"></span></td>
                            <td>{{ $k['nama'] }}</td>
                            <td>{{ $k['pusat'] ?: '–' }}</td>
                            <td class="angka">{{ $k['jemaat'] ?? '–' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center">Belum ada data klasis.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                <p class="catatan">Nomor pada peta menunjukkan kantor klasis; bidang berwarna menunjukkan wilayah pelayanan.
                    Dicetak {{ now()->translatedFormat('d F Y') }}. Peta dasar &copy; kontributor OpenStreetMap; batas kabupaten: GADM.</p>
            </div>
        </div>
    </div>
@else
    <div id="map"></div>
    <div class="aksi">
        <a class="tombol" href="{{ route('admin.dashboard.peta_widget', array_filter(['print' => 1, 'klasis' => $satuKlasis?->id])) }}" target="_blank" rel="noopener">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak
        </a>
    </div>
    @if(count($petaKlasis) > 1)
        <details class="legenda" id="legenda">
            <summary>Daftar klasis ({{ count($petaKlasis) }})</summary>
            <ul>
                @foreach($petaKlasis as $k)
                    <li><span class="swatch" style="background: {{ $k['warna'] }}"></span> {{ $k['no'] }}. {{ $k['nama'] }}</li>
                @endforeach
            </ul>
        </details>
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

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const CETAK = @json($isPrint);
    const data = @json($petaKlasis);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const rata = (s) => String(s || '').toUpperCase().replace(/^(KABUPATEN|KAB\.?|KOTA)\s+/, '').replace(/[^A-Z]/g, '');

    const map = L.map('map', { zoomSnap: 0.25, zoomControl: ! CETAK, attributionControl: ! CETAK, center: [-4.2, 137.5], zoom: 6 });
    if (! CETAK) map.attributionControl.setPrefix(false);
    const dasar = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(map);

    const sorot = L.featureGroup().addTo(map); // semua tanda klasis, untuk menyesuaikan pandangan
    const popup = (k) => `<b>${k.no}. ${esc(k.nama)}</b>` + (k.pusat ? `<br>Pusat: ${esc(k.pusat)}` : '')
        + (k.jemaat !== null ? `<br>${k.jemaat} jemaat` : '')
        + `<br><a href="${k.lihat}" target="_top">Lihat klasis</a>` + (k.atur ? ` · <a href="${k.atur}" target="_top">Atur wilayah</a>` : '');
    const gaya = (k) => ({ color: k.warna, weight: 2, opacity: .9, fillColor: k.warna, fillOpacity: CETAK ? .45 : .4 });

    // 1. Arsiran wilayah yang ditandai sendiri (kabupaten terpilih / bidang gambar).
    data.forEach(k => {
        if (! k.arsiran) return;
        k.lapis = L.geoJSON(k.arsiran, { style: () => gaya(k) }).bindPopup(popup(k)).bindTooltip(esc(k.nama), { sticky: true });
        k.lapis.addTo(map); sorot.addLayer(k.lapis);
    });

    // 2. Titik kantor klasis (bernomor sesuai daftar).
    data.forEach(k => {
        if (k.lat === null || k.lng === null) return;
        const ikon = L.divIcon({ className: '', html: `<div class="pin" style="background:${k.warna}">${k.no}</div>`, iconSize: [26, 26], iconAnchor: [13, 13] });
        const m = L.marker([k.lat, k.lng], { icon: ikon, zIndexOffset: 1000 }).bindPopup(popup(k)).addTo(map);
        if (! CETAK) m.bindTooltip(esc(k.nama), { direction: 'top', offset: [0, -12] });
        sorot.addLayer(m);
    });

    // 3. Batas kabupaten + cadangan pewarnaan bagi klasis yang belum diarsir (nama kabupaten_kota).
    const kab = fetch(@json(asset('peta/papua-kab.geojson')))
        .then(r => { if (! r.ok) throw new Error('peta ' + r.status); return r.json(); })
        .then(geo => {
            const cadangan = data.filter(k => ! k.arsiran && k.kabupaten);
            const lapisKab = L.geoJSON(geo, {
                style: (f) => {
                    const nama = rata(f.properties.NAME_2);
                    const k = cadangan.find(c => { const d = rata(c.kabupaten); return d && nama && (nama.includes(d) || d.includes(nama)); });
                    return k ? gaya(k) : { color: '#64748b', weight: 1, opacity: .7, dashArray: '3', fillOpacity: 0 };
                },
                onEachFeature: (f, l) => {
                    const nama = rata(f.properties.NAME_2);
                    const k = cadangan.find(c => { const d = rata(c.kabupaten); return d && nama && (nama.includes(d) || d.includes(nama)); });
                    if (k) { l.bindPopup(popup(k)); if (! k.lapis) { k.lapis = l; sorot.addLayer(l); } }
                    l.bindTooltip(f.properties.NAME_2, CETAK ? { permanent: true, direction: 'center', className: 'label-kab' } : { sticky: true });
                },
            }).addTo(map);
            lapisKab.bringToBack();
        })
        .catch(() => { /* batas kabupaten gagal dimuat: arsiran dan titik klasis tetap tampil */ });

    // 4. Nomor di tengah arsiran untuk klasis yang tidak punya titik kantor.
    const nomorArsiran = () => data.forEach(k => {
        if (k.lat !== null || ! k.lapis) return;
        const ikon = L.divIcon({ className: '', html: `<div class="label-angka">${k.no}</div>`, iconSize: [22, 22], iconAnchor: [11, 11] });
        L.marker(k.lapis.getBounds().getCenter(), { icon: ikon, interactive: false }).addTo(map);
    });

    const pas = () => {
        if (sorot.getLayers().length) map.fitBounds(sorot.getBounds(), { padding: CETAK ? [20, 20] : [40, 40], maxZoom: data.length === 1 ? 10 : 9, animate: false });
    };
    pas();

    kab.then(() => {
        nomorArsiran();
        pas();
        if (! CETAK) {
            const leg = document.getElementById('legenda');
            if (leg && window.innerWidth >= 700) leg.open = true;
            return;
        }
        // Cetak otomatis setelah ubin peta selesai dimuat (cadangan 10 detik bila jaringan lambat).
        let sudah = false;
        const status = document.getElementById('status');
        const cetak = () => { if (sudah) return; sudah = true; status.textContent = 'Siap dicetak.'; setTimeout(() => window.print(), 300); };
        setTimeout(() => { dasar.isLoading() ? dasar.once('load', cetak) : cetak(); }, 400);
        setTimeout(cetak, 10000);
    });
})();
</script>
</body>
</html>
