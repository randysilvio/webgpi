{{-- Titik gereja di peta: klik peta, geser pin, atau ketik "lintang, bujur" -> koordinat_gps. --}}
@php
    $j = $jemaat ?? null;
    $klasisJemaat = $j?->klasis;
    $awal = [
        'titik' => (string) old('koordinat_gps', $j->koordinat_gps ?? ''),
        'perkiraan' => (bool) old('titik_perkiraan', $j->titik_perkiraan ?? false),
        'klasis' => $klasisJemaat ? [\App\Support\PetaWilayah::angka($klasisJemaat->latitude), \App\Support\PetaWilayah::angka($klasisJemaat->longitude)] : [null, null],
    ];
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('aset/leaflet/leaflet-1.9.4.css') }}">
@endpush

<div x-data="titikJemaat(@js($awal))" x-init="mulai()" class="space-y-3">
    <div x-ref="peta" class="h-[460px] w-full rounded-xl border border-slate-200 bg-slate-100 relative z-0"></div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
        <div>
            <label class="label" for="koordinat_gps">Lintang, bujur</label>
            <input type="text" id="koordinat_gps" name="koordinat_gps" x-model="titik" @change="perkiraan = false; pasang(true)" class="input w-full" placeholder="-2.9262, 132.2929">
            @error('koordinat_gps') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div class="flex flex-wrap gap-2 md:justify-end">
            <button type="button" class="btn-light btn-sm" @click="lokasiSaya()">Pakai lokasi saya</button>
            <button type="button" class="btn-ghost btn-sm" x-show="titik" @click="titik = ''; perkiraan = false; pasang()">Hapus titik</button>
        </div>
    </div>
    <input type="hidden" name="titik_perkiraan" value="0">
    <label class="inline-flex items-center gap-2 text-sm text-slate-700" x-show="titik">
        <input type="checkbox" name="titik_perkiraan" value="1" x-model="perkiraan" class="rounded border-slate-300">
        Letak masih perkiraan. Hapus centang bila sudah tepat di gedung gereja.
    </label>
    <p class="hint" x-text="pesan || 'Klik letak gedung gereja di peta, atau geser pinnya. Titik ini tampil di peta klasis dan cetakannya.'"></p>
</div>

@push('scripts')
<script src="{{ asset('aset/leaflet/leaflet-1.9.4.js') }}"></script>
<script>
function titikJemaat(awal) {
    let peta, pin; // di luar data Alpine: proxy reaktif merusak Leaflet
    const bulat = (n) => Math.round(n * 1e5) / 1e5;
    const urai = (s) => {
        const b = String(s).trim().split(/\s*;\s*|\s*,\s+|\s+/);
        const [la, lo] = (b.length === 2 ? b : String(s).split(',')).map(x => parseFloat(x.replace(',', '.')));
        return Math.abs(la) <= 90 && Math.abs(lo) <= 180 ? [la, lo] : null;
    };

    return {
        titik: awal.titik, perkiraan: awal.perkiraan, pesan: '',

        mulai() {
            const t = urai(this.titik), k = awal.klasis;
            peta = L.map(this.$refs.peta).setView(t || (k[0] !== null && k[1] !== null ? k : [-4.2, 135.5]), t ? 14 : (k[0] !== null && k[1] !== null ? 10 : 6));
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(peta);
            peta.attributionControl.setPrefix(false);
            peta.on('click', (e) => this.simpan(e.latlng));
            this.pasang();
        },

        simpan(p) { this.titik = bulat(p.lat) + ', ' + bulat(p.lng); this.perkiraan = false; this.pesan = ''; this.pasang(); },

        pasang(geser = false) {
            const t = urai(this.titik);
            if (! t) { if (pin) { pin.remove(); pin = null; } return; }
            if (pin) pin.setLatLng(t);
            else {
                pin = L.marker(t, { draggable: true, icon: L.divIcon({ className: '', iconSize: [26, 26], iconAnchor: [13, 13], html: '<div style="width:26px;height:26px;border-radius:50%;background:#1d4e89;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.4)"></div>' }) }).addTo(peta);
                pin.on('dragend', () => this.simpan(pin.getLatLng()));
            }
            if (geser) peta.setView(t, Math.max(peta.getZoom(), 14));
        },

        lokasiSaya() {
            if (! navigator.geolocation) { this.pesan = 'Perangkat ini tidak mendukung lokasi.'; return; }
            this.pesan = 'Mencari lokasi…';
            navigator.geolocation.getCurrentPosition((p) => {
                this.simpan({ lat: p.coords.latitude, lng: p.coords.longitude });
                peta.setView([p.coords.latitude, p.coords.longitude], 16);
            }, () => { this.pesan = 'Lokasi tidak dapat dibaca. Izinkan akses lokasi atau klik di peta.'; }, { enableHighAccuracy: true, timeout: 15000 });
        },
    };
}
</script>
@endpush
