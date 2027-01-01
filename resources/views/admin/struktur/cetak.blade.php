@php
    [$label, $lebar, $tinggi, $dpi, $guna] = \App\Support\LembarBagan::UKURAN[$kertas];
    $tautan = fn ($ubah) => route('admin.struktur.cetak', array_merge($param, ['kertas' => $kertas, 'foto' => $foto ? 1 : 0] + ($kosong ? ['isi' => 'kosong'] : []), $ubah));
    $kurang = $lembar->kurangTajam();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $nama }} - {{ $label }}</title>
    <style>
        @page { size: {{ $lebar }}cm {{ $tinggi }}cm; margin: 0; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; background: #d9dce3; font: 14px/1.45 Arial, sans-serif; color: #15171c; }
        .bilah { background: #fff; border-bottom: 1px solid #bcc1cc; padding: 14px 20px; display: flex; flex-wrap: wrap; gap: 12px 18px; align-items: end; }
        .bilah label { display: block; font-size: 12px; color: #565d6b; margin-bottom: 3px; }
        .bilah select, .bilah button { font: inherit; height: 38px; padding: 0 12px; border: 1px solid #8ba2d0; border-radius: 3px; background: #fff; color: #14306e; cursor: pointer; }
        .bilah .utama { background: #14306e; border-color: #14306e; color: #fff; font-weight: bold; }
        .bilah button:disabled { opacity: .55; cursor: wait; }
        .info { padding: 10px 20px; background: #f0f3fa; border-bottom: 1px solid #d9dce3; }
        .info p { margin: 0 0 4px; }
        .ingat { background: #fdf8e6; border-bottom: 1px solid #e2c24a; padding: 10px 20px; }
        .pratinjau { padding: 20px; }
        .pratinjau svg { display: block; width: 100%; max-width: 1500px; height: auto; margin: 0 auto; background: #fff; }
        @media print {
            .bilah, .info, .ingat { display: none; }
            html, body { background: #fff; width: {{ $lebar }}cm; height: {{ $tinggi - .05 }}cm; overflow: hidden; }
            .pratinjau { padding: 0; }
            .pratinjau svg { width: {{ $lebar }}cm; height: {{ $tinggi - .05 }}cm; max-width: none; margin: 0; }
        }
    </style>
</head>
<body>
<div class="bilah">
    <div>
        <label for="ukuran">Ukuran cetak</label>
        <select id="ukuran" onchange="location.href = this.value">
            @foreach(\App\Support\LembarBagan::UKURAN as $kode => [$n, , , , $g])<option value="{{ $tautan(['kertas' => $kode]) }}" @selected($kode === $kertas)>{{ $n }} - {{ $g }}</option>@endforeach
        </select>
    </div>
    @unless($kantorBaru)
        <div>
            <label for="isi">Isi bagan</label>
            <select id="isi" onchange="location.href = this.value">
                <option value="{{ $tautan(['isi' => 'nama']) }}" @selected(! $kosong)>Nama pejabat</option>
                <option value="{{ $tautan(['isi' => 'kosong']) }}" @selected($kosong)>Template kosong</option>
            </select>
        </div>
    @endunless
    <div>
        <label for="foto">Foto</label>
        <select id="foto" onchange="location.href = this.value">
            <option value="{{ $tautan(['foto' => 1]) }}" @selected($foto)>{{ $kosong ? 'Dengan kotak foto' : 'Dengan foto' }}</option>
            <option value="{{ $tautan(['foto' => 0]) }}" @selected(! $foto)>{{ $kosong ? 'Tanpa kotak foto' : 'Tanpa foto' }}</option>
        </select>
    </div>
    <button type="button" class="utama" onclick="window.print()">Cetak / Simpan PDF</button>
    <button type="button" id="jpg">Unduh JPG {{ $dpi }} dpi</button>
    <button type="button" id="svg">Unduh SVG</button>
    <span id="status" role="status"></span>
</div>
<div class="info">
    <p><strong>Untuk percetakan, kirim PDF.</strong> Tulisan dan garisnya vektor sehingga tidak pecah pada ukuran berapa pun. Pada jendela cetak pilih tujuan "Simpan sebagai PDF"; ukuran {{ $label }} ({{ str_replace('.', ',', $lebar) }} × {{ str_replace('.', ',', $tinggi) }} cm) sudah diatur.</p>
    <p>Bila percetakan hanya menerima gambar, pakai JPG ({{ number_format($lebar / 2.54 * $dpi, 0, ',', '.') }} × {{ number_format($tinggi / 2.54 * $dpi, 0, ',', '.') }} piksel). Cetak 100%, jangan diperbesar lagi.</p>
</div>
@if($kurang)
    <div class="ingat"><strong>Kurang tajam pada ukuran {{ $label }}:</strong> {{ implode(', ', array_slice($kurang, 0, 12)) }}{{ count($kurang) > 12 ? ', dan '.(count($kurang) - 12).' lainnya' : '' }}. Ganti dengan berkas yang lebih besar, atau pilih ukuran cetak yang lebih kecil.</div>
@endif
<div class="pratinjau" id="lembar">{!! $lembar->svg() !!}</div>
<script>
(() => {
    const nama = @js(\Illuminate\Support\Str::slug($nama.' '.str_replace('×', 'x', $label)));
    const px = [@js((int) round($lebar / 2.54 * $dpi)), @js((int) round($tinggi / 2.54 * $dpi))], dpi = @js($dpi);
    const status = document.getElementById('status');
    const keData = (b) => new Promise((ok, gagal) => { const r = new FileReader(); r.onload = () => ok(r.result); r.onerror = gagal; r.readAsDataURL(b); });

    // Foto ditanam ke dalam berkas supaya unduhan utuh saat dibuka di komputer percetakan.
    async function berkasSvg() {
        const s = document.querySelector('#lembar svg').cloneNode(true);
        for (const g of s.querySelectorAll('image')) {
            const url = g.getAttribute('href');
            if (url.startsWith('data:')) continue;
            const r = await fetch(new URL(url, location.href).pathname);
            if (! r.ok) throw new Error('Foto tidak dapat dimuat.');
            g.setAttribute('href', await keData(await r.blob()));
        }
        return s;
    }
    function unduh(blob, akhiran) {
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = nama + akhiran;
        a.click();
        setTimeout(() => URL.revokeObjectURL(a.href), 60000);
    }
    async function jpg() {
        const s = await berkasSvg();
        s.setAttribute('width', px[0]);
        s.setAttribute('height', px[1]);
        const url = URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(s)], { type: 'image/svg+xml' }));
        const img = new Image();
        img.src = url;
        await img.decode();
        const k = document.createElement('canvas');
        [k.width, k.height] = px;
        const c = k.getContext('2d');
        if (! c) throw new Error('kanvas');
        c.fillStyle = '#fff';
        c.fillRect(0, 0, k.width, k.height);
        c.drawImage(img, 0, 0, k.width, k.height);
        URL.revokeObjectURL(url);
        const blob = await new Promise((ok) => k.toBlob(ok, 'image/jpeg', .95));
        k.width = k.height = 0;
        if (! blob) throw new Error('kanvas');
        // Tulis dpi ke kepala JFIF agar percetakan membaca ukuran fisik yang benar.
        const b = new Uint8Array(await blob.arrayBuffer());
        if (b[2] === 0xFF && b[3] === 0xE0) { b[13] = 1; b[14] = b[16] = dpi >> 8; b[15] = b[17] = dpi & 255; }
        return new Blob([b], { type: 'image/jpeg' });
    }
    const pasang = (id, kerja) => document.getElementById(id).addEventListener('click', async (e) => {
        e.target.disabled = true;
        status.textContent = 'Menyiapkan berkas…';
        try { await kerja(); status.textContent = 'Berkas diunduh.'; }
        catch (x) { status.textContent = 'Perangkat ini tidak sanggup membuat gambar sebesar ini. Pakai "Simpan PDF" atau buka di komputer.'; }
        e.target.disabled = false;
    });
    pasang('jpg', async () => unduh(await jpg(), '.jpg'));
    pasang('svg', async () => unduh(new Blob([new XMLSerializer().serializeToString(await berkasSvg())], { type: 'image/svg+xml' }), '.svg'));
})();
</script>
</body>
</html>
