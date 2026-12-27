{{-- Ikon garis (Lucide). Ikon yang muncul belakangan (mis. dari Alpine) ikut digambar otomatis. --}}
<script src="{{ \App\Support\Aset::url('js/ikon.js') }}"></script>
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
