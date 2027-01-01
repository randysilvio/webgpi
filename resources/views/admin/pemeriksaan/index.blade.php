@extends('layouts.app')

@section('title', 'Pemeriksaan Sistem')
@section('header-title', 'Pemeriksaan Sistem')

@section('content')
<div class="space-y-6" x-data="pemeriksaan()">
    <div class="page-head">
        <div>
            <h2 class="page-title">Pemeriksaan Sistem</h2>
            <p class="page-sub">Cari sumber kendala per bagian. Pemeriksaan hanya membaca data, tidak mengubah apa pun.</p>
        </div>
        <button type="button" class="btn-primary" @click="semua()" :disabled="sibuk" x-text="sibuk ? 'Memeriksa…' : 'Periksa semua'">Periksa semua</button>
    </div>

    <p class="text-sm font-medium" role="status" x-text="ringkasan()"></p>

    @foreach(['Data dan server' => collect($daftar)->map(fn ($d) => ['judul' => $d[0], 'uraian' => $d[1]]),
              'Halaman' => collect($halaman)->mapWithKeys(fn ($h, $judul) => ['halaman-'.\Illuminate\Support\Str::slug($judul) => ['judul' => $judul, 'uraian' => 'Membuka '.count($h).' halaman dan memastikan tidak ada galat.']])] as $bagian => $kartu)
        <div class="card">
            <div class="card-head"><h3 class="card-title">{{ $bagian }}</h3></div>
            <div class="table-wrap">
                <table class="table-base">
                    <tbody>
                    @foreach($kartu as $kode => $k)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $k['judul'] }}</div>
                                <div class="text-xs text-slate-500">{{ $k['uraian'] }}</div>
                                <ul class="mt-2 space-y-1 text-sm" x-show="hasil['{{ $kode }}']" x-cloak>
                                    <template x-for="(h, i) in tampil('{{ $kode }}')" :key="i">
                                        <li>
                                            <span class="font-semibold" :class="{ 'text-rose-700': h.status === 'galat', 'text-amber-700': h.status === 'awas', 'text-emerald-800': h.status === 'ok' }" x-text="{ ok: 'Baik', awas: 'Perhatikan', galat: 'Masalah' }[h.status] + ':'"></span>
                                            <span x-text="h.teks"></span>
                                            <span class="text-slate-500" x-show="h.saran" x-text="h.saran"></span>
                                        </li>
                                    </template>
                                </ul>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <button type="button" class="btn-light btn-sm" @click="periksa('{{ $kode }}')" :disabled="jalan['{{ $kode }}']" x-text="jalan['{{ $kode }}'] ? 'Memeriksa…' : 'Periksa'" aria-label="Periksa {{ $k['judul'] }}">Periksa</button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
function pemeriksaan() {
    const halaman = @js(collect($halaman)->mapWithKeys(fn ($h, $judul) => ['halaman-'.\Illuminate\Support\Str::slug($judul) => $h]));
    const kode = [...@js(array_keys($daftar)), ...Object.keys(halaman)];
    const alamat = @js(route('admin.pemeriksaan.jalankan', '__KODE__'));
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const masuk = @js(route('login'));

    async function bukaHalaman(k, tambah) {
        let baik = 0;
        for (const [nama, url] of halaman[k]) {
            const mulai = performance.now();
            try {
                const r = await fetch(new URL(url).pathname, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
                await r.text();
                const detik = (performance.now() - mulai) / 1000;
                if (r.redirected && r.url.startsWith(masuk)) { tambah('galat', nama + ': diminta masuk kembali', 'Sesi habis. Masuk lagi lalu ulangi.'); return; }
                if (! r.ok) tambah(r.status >= 500 ? 'galat' : 'awas', nama + ': tidak terbuka (kode ' + r.status + ')', r.status >= 500 ? 'Lihat “Catatan galat” untuk penyebabnya.' : 'Periksa peran dan alamat halamannya.');
                else if (detik > 5) tambah('awas', nama + ': lambat, ' + detik.toFixed(1).replace('.', ',') + ' detik');
                else baik++;
            } catch (e) { tambah('galat', nama + ': server tidak menjawab', 'Periksa sambungan internet dan server.'); }
        }
        if (baik) tambah('ok', baik + ' halaman terbuka normal');
    }

    return {
        hasil: {}, jalan: {}, sibuk: false,
        async periksa(k) {
            this.jalan[k] = true;
            const h = [];
            const tambah = (status, teks, saran = '') => h.push({ status, teks, saran });
            try {
                if (halaman[k]) await bukaHalaman(k, tambah);
                else {
                    const r = await fetch(new URL(alamat.replace('__KODE__', k)).pathname, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' }, credentials: 'same-origin' });
                    if (r.status === 401 || r.status === 419) tambah('galat', 'Sesi habis', 'Muat ulang halaman lalu ulangi.');
                    else if (! r.ok) tambah('galat', 'Pemeriksaan gagal (kode ' + r.status + ')', 'Lihat “Catatan galat”.');
                    else h.push(...(await r.json()).hasil);
                }
            } catch (e) { tambah('galat', 'Server tidak menjawab', 'Periksa sambungan internet dan server.'); }
            this.hasil[k] = h;
            this.jalan[k] = false;
        },
        async semua() {
            this.sibuk = true;
            this.hasil = {};
            for (const k of kode) await this.periksa(k);   // satu per satu supaya server tidak terbebani
            this.sibuk = false;
        },
        tampil(k) {
            const urut = { galat: 0, awas: 1, ok: 2 };
            return [...(this.hasil[k] ?? [])].sort((a, b) => urut[a.status] - urut[b.status]);
        },
        ringkasan() {
            const s = Object.values(this.hasil).flat();
            if (! s.length) return '';
            const n = (x) => s.filter((h) => h.status === x).length;
            return Object.keys(this.hasil).length + ' dari ' + kode.length + ' bagian diperiksa: ' + n('galat') + ' masalah, ' + n('awas') + ' perlu diperhatikan, ' + n('ok') + ' baik.';
        },
    };
}
</script>
@endpush
