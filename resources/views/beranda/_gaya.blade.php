{{-- Gaya halaman depan: pembuka besar dengan stola di sambungan tulisan dan foto, berita, tentang, misi, pelayanan, peta, kontak. --}}
<style>
    .publik .judul-seksi { font-size: clamp(34px, 4.6vw, 62px); line-height: 1.03; }
    .publik .n-seksi { padding-block: clamp(64px, 8vw, 112px); }

    /* Pembuka: kain jatuh tepat di sambungan bidang biru dan foto, jadi tulisan dan wajah tidak tertutup. */
    .publik .panggung { position: relative; }
    .publik .panggung > canvas { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 2; }
    @media (min-width: 1024px) {
        .publik .panggung { grid-template-columns: minmax(0, 46fr) minmax(0, 54fr); height: calc(100svh - 108px); min-height: 600px; max-height: 920px; }
        .publik .panggung-isi { padding-right: 130px; padding-block: 36px 30px; }
        .publik .panggung-teks h2 { font-size: clamp(38px, 4.3vw, 66px); line-height: 1.02 !important; }
    }
    @media (max-width: 1023px) { .publik .panggung > canvas { height: 75vw; } }

    /* Pilihan berita: bilah waktu sekaligus judulnya. */
    .pilih-berita { display: grid; gap: 20px; margin-top: 24px; }
    .pilih-berita button { display: flex; flex-direction: column; text-align: left; font-size: 15px; line-height: 1.35; color: rgba(255, 255, 255, .72); transition: color .35s ease; }
    .pilih-berita button:hover, .pilih-berita [aria-current="true"] { color: #fff; }
    .pilih-berita .bilah { width: 100%; height: 3px; margin-bottom: 12px; }
    .pilih-berita button > span:last-child { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

    /* Berita: foto utuh di atas bidang judul. Judul TIDAK ditumpuk di atas foto, karena foto dari editor berita
       sudah memuat keterangan di bagian bawah gambarnya. */
    .n-berita { display: grid; grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); gap: clamp(28px, 4vw, 64px); }
    .n-berita.n-satu { grid-template-columns: minmax(0, 1fr); max-width: 860px; }
    .n-utama { position: relative; display: flex; flex-direction: column; border-radius: 10px; overflow: hidden; background: var(--biru); color: #fff; }
    .n-utama .bingkai { flex: 1 1 auto; border-radius: 0; }
    .n-utama .bingkai img { position: absolute; inset: 0; }
    .n-utama .n-isi { padding: clamp(20px, 2.4vw, 32px); }
    .n-utama time { color: rgba(255, 255, 255, .78); font-size: 15px; }
    .n-utama h3 { font-size: clamp(25px, 2.7vw, 36px); margin-top: 6px; }
    .n-daftar { display: flex; flex-direction: column; }
    .n-daftar li { position: relative; flex: 1; display: grid; grid-template-columns: 92px minmax(0, 1fr); gap: 20px; align-items: center; border-top: 1px solid var(--garis); padding-block: 20px; }
    .n-daftar li:last-child { border-bottom: 1px solid var(--garis); }
    .n-tgl { display: block; font-stretch: 88%; font-weight: 700; color: var(--biru); font-size: 52px; line-height: .9; letter-spacing: -.03em; }
    .n-tgl small { display: block; margin-top: 8px; font-size: 15px; line-height: 1.3; letter-spacing: 0; font-weight: 500; color: var(--abu); }
    .n-daftar h3 { font-size: clamp(20px, 1.9vw, 25px); line-height: 1.2; }
    .n-daftar p { margin-top: 6px; color: var(--abu); font-size: 16px; line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

    /* Tentang: foto menempel tepi layar, angka besar di bawahnya. */
    .n-tentang { display: grid; grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); align-items: stretch; background: var(--lembut); }
    .n-tentang > img { width: 100%; height: 100%; min-height: 560px; object-fit: cover; object-position: 50% 70%; }
    .n-tentang > div { align-self: center; max-width: 660px; padding: clamp(40px, 5vw, 88px) max(4vw, 20px) clamp(40px, 5vw, 88px) clamp(28px, 4.5vw, 76px); }
    .publik .n-tentang h2 { font-size: clamp(29px, 3vw, 44px); line-height: 1.1; }
    .n-angka { background: var(--biru); color: #fff; }
    .n-angka dl { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .n-angka dl > div { display: flex; flex-direction: column-reverse; justify-content: flex-end; padding: clamp(26px, 3vw, 44px) 24px; border-left: 1px solid rgba(255, 255, 255, .2); }
    .n-angka dl > div:first-child { border-left: 0; padding-left: 0; }
    .n-angka dd { font-size: clamp(40px, 6vw, 88px); line-height: .95; font-variant-numeric: tabular-nums; }
    .n-angka dt { margin-top: 10px; color: rgba(255, 255, 255, .78); }

    /* Visi dan misi: butir misi menyala satu per satu saat digulir. */
    .n-malam { background: #0d1f49; color: #fff; }
    .n-visi { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: clamp(32px, 6vw, 96px); align-items: start; }
    .n-visi .n-kata { margin-top: 20px; font-size: clamp(20px, 1.9vw, 26px); line-height: 1.45; color: rgba(255, 255, 255, .9); }
    .n-visi img { width: 100%; aspect-ratio: 5 / 4; object-fit: cover; border-radius: 10px; }
    .n-visi .n-tetap img { margin-top: 30px; }
    .n-misi li { display: grid; grid-template-columns: clamp(56px, 8vw, 116px) minmax(0, 1fr); gap: 12px; align-items: start; padding-block: clamp(24px, 3vw, 40px); border-top: 1px solid rgba(255, 255, 255, .25); }
    .n-misi li > span { font-size: clamp(56px, 7vw, 104px); line-height: .84; font-stretch: 88%; font-weight: 700; letter-spacing: -.04em; color: #d9b45a; }
    .n-misi h3 { font-size: clamp(25px, 2.7vw, 38px); margin-bottom: 10px; }
    .n-misi p { max-width: 52ch; color: rgba(255, 255, 255, .82); }
    .gerak .n-misi li { opacity: .36; transition: opacity .7s ease; }
    .gerak .n-misi li.nyala { opacity: 1; }

    /* Pelayanan: panel foto yang melebar saat ditunjuk. */
    .n-panel { display: flex; gap: 12px; min-height: clamp(440px, 46vw, 600px); margin-top: 44px; }
    .n-panel + .n-panel { margin-top: 12px; }
    .n-panel article { position: relative; flex: 1 1 0; min-width: 0; display: flex; flex-direction: column; justify-content: flex-end; border-radius: 10px; overflow: hidden; color: #fff; background: var(--biru); transition: flex-grow .9s cubic-bezier(.3, 0, .1, 1); }
    .n-panel article > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: 50% 65%; }
    .n-panel article > div { position: relative; padding: 130px 28px 28px; background: linear-gradient(rgba(10, 25, 59, 0), rgba(10, 25, 59, .84) 130px, rgba(10, 25, 59, .95)); }
    .n-panel h3 { font-size: clamp(27px, 2.7vw, 38px); }
    .n-panel :is(p, ul) { max-width: 360px; margin-top: 10px; font-size: 16px; line-height: 1.5; color: rgba(255, 255, 255, .9); }
    .n-panel ul { list-style: disc; padding-left: 18px; }
    @media (min-width: 1024px) {
        .n-panel article:first-child { flex-grow: 1.9; }
        .n-panel:hover article { flex-grow: 1; }
        .n-panel article:hover { flex-grow: 1.9; }
    }
    .n-kategori { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); margin-top: 48px; border-top: 2px solid var(--biru); }
    .n-kategori > div { padding: 20px 14px 4px 0; }
    .n-kategori dt { font-size: clamp(22px, 2.35vw, 33px); color: var(--biru); }
    .n-kategori dd { margin-top: 4px; color: var(--abu); font-size: 16px; line-height: 1.4; }

    /* Tahun gerejawi: kain lebih besar, ruang kosong dipangkas. */
    .publik #tahun-gerejawi { padding-bottom: clamp(36px, 4vw, 56px); }
    .publik #tahun-gerejawi h2 { font-size: clamp(30px, 3.6vw, 48px); }
    .publik #tahun-gerejawi > .relative { margin-top: 56px; }
    @media (min-width: 768px) { .publik #tahun-gerejawi svg[data-pita], .publik #tahun-gerejawi span.w-px { height: 190px; } }

    /* Wilayah: peta di bidang malam. */
    .publik #wilayah { --abu: rgba(255, 255, 255, .76); }
    .publik #wilayah .tautan { color: #fff; text-decoration-color: rgba(255, 255, 255, .5); }
    .publik #wilayah .daratan { fill: #24418a; stroke: #24418a; }
    .publik #wilayah .wilayah { fill: #6f8cd0; stroke: #0d1f49; }
    .publik #wilayah .titik { fill: #fff; stroke: #0d1f49; }
    .publik #wilayah .nyala .wilayah { fill: #d9b45a; }
    .publik #wilayah .nyala .titik { fill: #fff; }
    .publik #wilayah .daftar-klasis li { border-color: rgba(255, 255, 255, .22) !important; }
    .publik #wilayah .daftar-klasis li::before { background: #d9b45a; }

    /* Kontak: alamat di atas foto kantor, formulir di sampingnya. */
    .n-kontak { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); }
    .n-alamat { position: relative; display: flex; flex-direction: column; justify-content: flex-end; min-height: 620px; padding: clamp(40px, 5vw, 80px) max(4vw, 20px); background: #0d1f49; color: #fff; overflow: hidden; }
    .n-alamat > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: 50% 30%; }
    .n-alamat::after { content: ""; position: absolute; inset: 0; background: linear-gradient(rgba(13, 31, 73, .72), rgba(13, 31, 73, .95) 60%); }
    .n-alamat > div { position: relative; z-index: 1; --abu: rgba(255, 255, 255, .84); --garis: rgba(255, 255, 255, .25); }
    .n-kontak form { display: flex; flex-direction: column; justify-content: center; padding: clamp(32px, 5vw, 80px) max(4vw, 20px); background: var(--lembut); }

    @media (max-width: 1023px) {
        .n-berita, .n-tentang, .n-visi, .n-kontak { grid-template-columns: minmax(0, 1fr); }
        .n-tentang > img { min-height: 0; aspect-ratio: 4 / 3; }
        .n-angka dl { grid-template-columns: 1fr 1fr; }
        .n-angka dl > div:nth-child(odd) { border-left: 0; padding-left: 0; }
        .n-angka dl > div:nth-child(n+3) { border-top: 1px solid rgba(255, 255, 255, .2); }
        .n-panel { flex-direction: column; min-height: 0; }
        .n-panel article { flex: none; min-height: 320px; }
        .n-alamat { min-height: 520px; }
        .pilih-berita button { padding-block: 14px; }
        .pilih-berita .bilah { margin: 0; }
        .pilih-berita button > span:last-child { display: none; }
    }
    @media (min-width: 1024px) { .n-visi .n-tetap { position: sticky; top: 104px; } }
    @media (prefers-reduced-motion: reduce) { .n-panel article, .n-misi li { transition: none; } }
</style>
