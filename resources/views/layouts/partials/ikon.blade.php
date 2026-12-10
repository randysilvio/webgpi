{{-- Ikon garis (Lucide). Ikon yang muncul belakangan (mis. dari Alpine) ikut digambar otomatis. --}}
<script src="https://unpkg.com/lucide@0.453.0/dist/umd/lucide.min.js"></script>
<script>
    (function () {
        if (!window.lucide) return;
        let terjadwal = false;
        const gambar = () => { terjadwal = false; window.lucide.createIcons(); };
        gambar();
        new MutationObserver(() => {
            if (!terjadwal && document.querySelector('i[data-lucide]')) { terjadwal = true; requestAnimationFrame(gambar); }
        }).observe(document.body, { childList: true, subtree: true });
    })();
</script>
