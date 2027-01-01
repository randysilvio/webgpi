{{--
    Penanda wilayah pelayanan klasis di peta.
    - Titik kantor: klik peta (atau ketik lintang/bujur) -> latitude/longitude.
    - Pilih kabupaten: klik kabupaten untuk mengarsir/membatalkan satu kabupaten utuh.
    - Arsir sendiri: gambar bidang wilayah (klik titik demi titik, klik titik pertama untuk selesai).
    Arsiran disimpan sebagai GeoJSON di input "arsiran_peta".
--}}
@php
    $k = $klasis ?? null;
    $awal = [
        'lat' => old('latitude', $k->latitude ?? ''),
        'lng' => old('longitude', $k->longitude ?? ''),
        'perkiraan' => (bool) old('titik_perkiraan', $k->titik_perkiraan ?? false),
        'warna' => \App\Support\PetaWilayah::warna(old('warna_peta', $k->warna_peta ?? null)),
        'arsiran' => old('arsiran_peta', \App\Support\PetaWilayah::adaKolomArsiran() ? ($k->arsiran_peta ?? '') : ''),
        'lain' => $petaLain ?? [],
        'geojson' => asset('peta/papua-kab.geojson'),
    ];
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('aset/leaflet/leaflet-1.9.4.css') }}">
    <link rel="stylesheet" href="{{ asset('aset/leaflet/geoman-2.17.0.css') }}">
    <style>
        .peta-klasis .leaflet-container { font-family: inherit; }
        .peta-klasis .label-lain { background: rgba(255,255,255,.85); border: 0; box-shadow: none; font-size: 11px; font-weight: 600; color: #334155; padding: 1px 5px; }
        .peta-klasis .label-lain::before { display: none; }
        .pin-kantor { width: 26px; height: 26px; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 2px 6px rgba(0,0,0,.4); }
    </style>
@endpush

<div x-data="petaKlasis(@js($awal))" x-init="mulai()" class="peta-klasis space-y-3">
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" class="btn-sm" :class="mode === 'titik' ? 'btn-primary' : 'btn-light'" @click="pilihMode('titik')">
            Titik kantor
        </button>
        <button type="button" class="btn-sm" :class="mode === 'kabupaten' ? 'btn-primary' : 'btn-light'" @click="pilihMode('kabupaten')">
            Pilih kabupaten
        </button>
        <button type="button" class="btn-sm" :class="mode === 'arsir' ? 'btn-primary' : 'btn-light'" @click="pilihMode('arsir')">
            Arsir sendiri
        </button>
        <button type="button" class="btn-sm" :class="mode === 'ubah' ? 'btn-primary' : 'btn-light'" @click="pilihMode('ubah')" x-show="jumlahGambar > 0">
            Ubah bentuk
        </button>
        <button type="button" class="btn-sm" :class="mode === 'hapus' ? 'btn-danger' : 'btn-light'" @click="pilihMode('hapus')" x-show="jumlahArsiran > 0">
            Hapus arsiran
        </button>
        <label class="ml-auto inline-flex items-center gap-2 text-sm text-slate-600">
            Warna
            <input type="color" name="warna_peta" x-model="warna" @input="warnai()" title="Bila tidak diganti, peta memberi warna pembeda otomatis" class="h-9 w-12 p-1 border border-slate-300 rounded-lg cursor-pointer">
        </label>
    </div>

    <p class="text-sm rounded-lg px-3 py-2" :class="mode ? 'bg-brand-50 text-brand-900' : 'bg-slate-50 text-slate-600'" x-text="petunjuk()"></p>

    <div x-ref="peta" class="h-[460px] w-full rounded-xl border border-slate-200 bg-slate-100 relative z-0"></div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 items-end">
        <div>
            <label class="label">Lintang (latitude)</label>
            <input type="text" name="latitude" x-model="lat" @change="titikDariIsian()" class="input" placeholder="-2.9333" inputmode="decimal">
            @error('latitude') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Bujur (longitude)</label>
            <input type="text" name="longitude" x-model="lng" @change="titikDariIsian()" class="input" placeholder="132.2950" inputmode="decimal">
            @error('longitude') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div class="col-span-2 flex flex-wrap gap-2 md:justify-end">
            <button type="button" class="btn-ghost btn-sm" x-show="lat || lng" @click="hapusTitik()">Hapus titik</button>
            <button type="button" class="btn-ghost btn-sm text-red-600" x-show="jumlahArsiran > 0" @click="hapusSemua()">Hapus semua arsiran</button>
        </div>
    </div>
    <input type="hidden" name="titik_perkiraan" value="0">
    <label class="inline-flex items-center gap-2 text-sm text-slate-700" x-show="lat && lng">
        <input type="checkbox" name="titik_perkiraan" value="1" x-model="perkiraan" class="rounded border-slate-300">
        Titik kantor masih perkiraan. Hapus centang bila letaknya sudah tepat.
    </label>
    <p class="hint" x-text="ringkasan()"></p>
    <input type="hidden" name="arsiran_peta" x-ref="arsiran">
    @error('arsiran_peta') <p class="field-error">{{ $message }}</p> @enderror
</div>

@push('scripts')
<script src="{{ asset('aset/leaflet/leaflet-1.9.4.js') }}"></script>
<script src="{{ asset('aset/leaflet/geoman-2.17.0.js') }}"></script>
<script>
function petaKlasis(awal) {
    // Objek Leaflet disimpan di luar data Alpine (proxy reaktif merusak Leaflet).
    let peta, arsiran, pin, lapisKab;
    const rata = (s) => String(s || '').toUpperCase().replace(/^(KABUPATEN|KAB\.?|KOTA)\s+/, '').replace(/[^A-Z]/g, '');
    const bulat = (n) => Math.round(n * 1e5) / 1e5;

    return {
        mode: '', perkiraan: awal.perkiraan, warna: awal.warna, lat: String(awal.lat ?? ''), lng: String(awal.lng ?? ''),
        jumlahArsiran: 0, jumlahGambar: 0, kabupatenTerpilih: [],

        mulai() {
            peta = L.map(this.$refs.peta, { zoomSnap: 0.25 }).setView([-3.2, 133.5], 7);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(peta);
            peta.attributionControl.setPrefix(false);
            try { peta.pm.setLang('id'); } catch (e) {}
            peta.pm.setGlobalOptions({ snappable: true, allowSelfIntersection: false });

            // Wilayah klasis lain (sebagai acuan, tidak bisa diklik).
            const acuan = L.featureGroup().addTo(peta);
            (awal.lain || []).forEach(k => {
                if (k.arsiran) {
                    L.geoJSON(k.arsiran, { interactive: false, pmIgnore: true, style: { color: k.warna, weight: 1, dashArray: '4', fillColor: k.warna, fillOpacity: 0.18 } })
                        .eachLayer(l => acuan.addLayer(l));
                }
                if (k.lat !== null && k.lng !== null) {
                    L.circleMarker([k.lat, k.lng], { radius: 4, color: '#fff', weight: 1, fillColor: k.warna, fillOpacity: 1, interactive: false, pmIgnore: true })
                        .bindTooltip(k.nama, { permanent: true, direction: 'right', className: 'label-lain', offset: [6, 0] }).addTo(acuan);
                }
            });

            arsiran = L.featureGroup().addTo(peta);
            if (awal.arsiran) {
                try {
                    L.geoJSON(typeof awal.arsiran === 'string' ? JSON.parse(awal.arsiran) : awal.arsiran)
                        .eachLayer(l => this.tambahArsiran(l, l.feature?.properties?.kabupaten || null));
                } catch (e) {}
            }
            this.titikDariIsian(false);

            peta.on('click', (e) => {
                if (this.mode !== 'titik') return;
                this.lat = String(bulat(e.latlng.lat)); this.lng = String(bulat(e.latlng.lng));
                this.perkiraan = false;
                this.titikDariIsian(false);
            });
            peta.on('pm:create', (e) => {
                this.tambahArsiran(e.layer, null);
                this.mode = ''; this.simpan();
            });

            fetch(awal.geojson).then(r => r.json()).then(data => {
                lapisKab = L.geoJSON(data, {
                    pmIgnore: true,
                    style: { color: '#64748b', weight: 1, fillOpacity: 0, fillColor: '#64748b' },
                    onEachFeature: (f, l) => {
                        l.bindTooltip(f.properties.NAME_2, { sticky: true });
                        l.on('click', () => { if (this.mode === 'kabupaten') this.alihKabupaten(f); });
                        l.on('mouseover', () => { if (this.mode === 'kabupaten') l.setStyle({ fillOpacity: 0.15 }); });
                        l.on('mouseout', () => l.setStyle({ fillOpacity: 0 }));
                    },
                }).addTo(peta);
                lapisKab.bringToBack();
            }).catch(() => {});

            this.pasPandangan(acuan);
            this.simpan();
        },

        pasPandangan(acuan) {
            const batas = L.latLngBounds([]);
            if (arsiran.getLayers().length) batas.extend(arsiran.getBounds());
            if (pin) batas.extend(pin.getLatLng());
            if (! batas.isValid() && acuan.getLayers().length) batas.extend(acuan.getBounds());
            if (batas.isValid()) peta.fitBounds(batas, { padding: [30, 30], maxZoom: 10, animate: false });
        },

        gaya() { return { color: this.warna, weight: 2, fillColor: this.warna, fillOpacity: 0.4 }; },

        tambahArsiran(layer, kabupaten) {
            layer.setStyle(this.gaya());
            layer._kabupaten = kabupaten;
            // Kabupaten utuh terlalu banyak titik untuk diubah bentuknya: cukup dipilih/dibatalkan.
            if (kabupaten) layer.options.pmIgnore = true;
            layer.on('click', (e) => {
                const batal = this.mode === 'hapus' || (this.mode === 'kabupaten' && layer._kabupaten);
                if (batal) { L.DomEvent.stopPropagation(e); arsiran.removeLayer(layer); this.simpan(); }
            });
            layer.on('pm:edit pm:dragend', () => this.simpan());
            arsiran.addLayer(layer);
        },

        alihKabupaten(f) {
            const nama = f.properties.NAME_2;
            const ada = arsiran.getLayers().find(l => l._kabupaten && rata(l._kabupaten) === rata(nama));
            if (ada) arsiran.removeLayer(ada);
            else L.geoJSON(f).eachLayer(l => this.tambahArsiran(l, nama));
            this.simpan();
        },

        pilihMode(m) {
            const baru = this.mode === m ? '' : m;
            peta.pm.disableDraw();
            arsiran.getLayers().forEach(l => l.pm && l.pm.disable());
            this.mode = baru;
            peta.getContainer().style.cursor = baru === 'titik' || baru === 'kabupaten' ? 'crosshair' : '';
            if (baru === 'arsir') {
                peta.pm.enableDraw('Polygon', { continueDrawing: false, pathOptions: this.gaya(), templineStyle: { color: this.warna }, hintlineStyle: { color: this.warna, dashArray: [5, 5] } });
            }
            if (baru === 'ubah') arsiran.getLayers().forEach(l => { if (! l._kabupaten && l.pm) l.pm.enable({ allowSelfIntersection: false }); });
        },

        petunjuk() {
            return {
                titik: 'Klik lokasi kantor klasis di peta. Titik juga bisa digeser.',
                kabupaten: 'Klik kabupaten untuk mengarsirnya utuh. Klik lagi untuk membatalkan.',
                arsir: 'Klik titik demi titik mengelilingi wilayah, lalu klik titik pertama untuk menutup arsiran.',
                ubah: 'Geser titik sudut arsiran untuk mengubah bentuknya. Tekan "Ubah bentuk" lagi bila selesai.',
                hapus: 'Klik arsiran yang ingin dihapus.',
            }[this.mode] || 'Pilih cara menandai wilayah: titik kantor, kabupaten utuh, atau arsir sendiri. Wilayah klasis lain tampil samar sebagai acuan.';
        },

        ringkasan() {
            const b = [];
            if (this.kabupatenTerpilih.length) b.push('Kabupaten: ' + this.kabupatenTerpilih.join(', '));
            if (this.jumlahGambar) b.push(this.jumlahGambar + ' arsiran digambar sendiri');
            if (this.lat && this.lng) b.push('Titik kantor: ' + this.lat + ', ' + this.lng);
            return b.length ? b.join(' · ') : 'Belum ada tanda wilayah.';
        },

        titikDariIsian(geser = true) {
            const la = parseFloat(String(this.lat).replace(',', '.')), lo = parseFloat(String(this.lng).replace(',', '.'));
            if (isNaN(la) || isNaN(lo) || Math.abs(la) > 90 || Math.abs(lo) > 180) { if (pin && ! this.lat && ! this.lng) { peta.removeLayer(pin); pin = null; } return; }
            if (! pin) {
                pin = L.marker([la, lo], { draggable: true, pmIgnore: true, icon: this.ikonPin() }).addTo(peta);
                pin.on('dragend', () => { this.perkiraan = false; const p = pin.getLatLng(); this.lat = String(bulat(p.lat)); this.lng = String(bulat(p.lng)); });
            } else pin.setLatLng([la, lo]);
            if (geser) peta.panTo([la, lo]);
        },

        ikonPin() { return L.divIcon({ className: '', html: `<div class="pin-kantor" style="background:${this.warna}"></div>`, iconSize: [26, 26], iconAnchor: [13, 13] }); },

        hapusTitik() { this.lat = ''; this.lng = ''; if (pin) { peta.removeLayer(pin); pin = null; } },

        hapusSemua() {
            if (! confirm('Hapus semua arsiran wilayah klasis ini?')) return;
            arsiran.clearLayers(); this.mode = ''; this.simpan();
        },

        warnai() {
            arsiran.getLayers().forEach(l => l.setStyle(this.gaya()));
            if (pin) pin.setIcon(this.ikonPin());
        },

        simpan() {
            const fitur = arsiran.getLayers().map(l => {
                const f = l.toGeoJSON(5);
                f.properties = l._kabupaten ? { kabupaten: l._kabupaten } : {};
                return f;
            });
            this.jumlahArsiran = fitur.length;
            this.jumlahGambar = arsiran.getLayers().filter(l => ! l._kabupaten).length;
            this.kabupatenTerpilih = arsiran.getLayers().filter(l => l._kabupaten).map(l => l._kabupaten);
            this.$refs.arsiran.value = fitur.length ? JSON.stringify({ type: 'FeatureCollection', features: fitur }) : '';
            if (! fitur.length && this.mode === 'hapus') this.mode = '';
        },
    };
}
</script>
@endpush
