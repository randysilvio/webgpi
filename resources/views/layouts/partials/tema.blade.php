{{--
    Tema bersama SIM GPI Papua (panel admin, halaman masuk, dan situs publik).
    Satu tempat untuk huruf, warna, dan komponen dasar agar tampilan seragam.
--}}
@unless($tanpaHuruf ?? false)
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600&display=swap" rel="stylesheet">
@endunless

<script src="https://cdn.tailwindcss.com?plugins=forms"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                    serif: ['Fraunces', 'Georgia', 'serif'],
                },
                colors: {
                    // Biru dongker: warna utama yang tenang dan resmi.
                    brand: { 50: '#f2f5fa', 100: '#e3e9f3', 200: '#c3cfe3', 300: '#93a9cc', 400: '#5f7fb0', 500: '#3d5f95', 600: '#2c4a7c', 700: '#223b65', 800: '#1b2f51', 900: '#142340', 950: '#0c1629' },
                    // Emas lembut: aksen seperlunya (penanda aktif, lencana).
                    emas: { 50: '#fbf8f1', 100: '#f4ecd9', 200: '#e8d7b0', 300: '#d9bd82', 400: '#c9a560', 500: '#b38b45', 600: '#96723a', 700: '#795b31' },
                },
                boxShadow: {
                    halus: '0 1px 2px rgba(15, 23, 42, .04), 0 1px 3px rgba(15, 23, 42, .04)',
                },
            },
        },
    }
</script>
<style type="text/tailwindcss">
    @layer base {
        html { -webkit-font-smoothing: antialiased; }
        [type='text'], [type='email'], [type='url'], [type='password'], [type='number'], [type='date'], [type='datetime-local'], [type='month'], [type='search'], [type='tel'], [type='time'], select, textarea {
            @apply rounded-lg border-slate-200 bg-white text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15;
        }
        [type='checkbox'], [type='radio'] { @apply border-slate-300 text-brand-700 focus:ring-brand-500/30; }
        [type='checkbox'] { @apply rounded; }
        [type='file'] { @apply text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200; }
        input:disabled, select:disabled, textarea:disabled, input[readonly] { @apply bg-slate-50 text-slate-500; }
        a { @apply transition-colors; }
    }
    @layer components {
        /* Kartu & struktur halaman */
        .card        { @apply bg-white rounded-2xl border border-slate-200/80 shadow-halus; }
        .card-head   { @apply flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-100; }
        .card-title  { @apply text-[15px] font-semibold text-slate-900; }
        .card-body   { @apply p-5; }
        .page-head   { @apply flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6; }
        .page-title  { @apply text-2xl font-bold tracking-tight text-slate-900; }
        .page-sub    { @apply text-sm text-slate-500 mt-1; }
        .section-label { @apply text-xs font-semibold tracking-[0.06em] uppercase text-slate-400; }

        /* Formulir */
        .label       { @apply block text-sm font-medium text-slate-700 mb-1.5; }
        .hint        { @apply mt-1 text-xs text-slate-500; }
        .input       { @apply w-full; }
        .field-error { @apply mt-1 text-xs text-rose-600; }

        /* Tombol */
        .btn         { @apply inline-flex items-center justify-center gap-2 rounded-lg px-4 h-10 text-sm font-semibold transition whitespace-nowrap disabled:opacity-50 disabled:pointer-events-none; }
        .btn-primary { @apply btn bg-brand-800 text-white hover:bg-brand-900 shadow-sm; }
        .btn-light   { @apply btn bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 hover:border-slate-300 shadow-sm; }
        .btn-ghost   { @apply btn text-slate-600 hover:bg-slate-100; }
        .btn-danger  { @apply btn bg-white text-rose-600 border border-rose-200 hover:bg-rose-50; }
        .btn-sm      { @apply h-8 px-3 text-xs rounded-md; }
        .btn-icon    { @apply inline-grid place-items-center w-8 h-8 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition; }

        /* Lencana */
        .badge          { @apply inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset; }
        .badge-netral   { @apply badge bg-slate-50 text-slate-600 ring-slate-200; }
        .badge-brand    { @apply badge bg-brand-50 text-brand-700 ring-brand-200; }
        .badge-sukses   { @apply badge bg-emerald-50 text-emerald-700 ring-emerald-200; }
        .badge-peringatan { @apply badge bg-amber-50 text-amber-800 ring-amber-200; }
        .badge-bahaya   { @apply badge bg-rose-50 text-rose-700 ring-rose-200; }
        .badge-emas     { @apply badge bg-emas-50 text-emas-700 ring-emas-200; }

        /* Tabel */
        .table-wrap  { @apply overflow-x-auto; }
        .table-base  { @apply w-full text-sm text-left; }
        .table-base thead th { @apply bg-slate-50/70 px-4 py-3 text-xs font-semibold text-slate-500 border-b border-slate-200 whitespace-nowrap; }
        .table-base tbody td { @apply px-4 py-3.5 border-b border-slate-100 align-middle; }
        .table-base tbody tr:last-child td { @apply border-b-0; }
        .table-base tbody tr { @apply transition-colors hover:bg-slate-50/60; }

        /* Statistik ringkas */
        .stat        { @apply card p-5; }
        .stat-label  { @apply text-sm text-slate-500; }
        .stat-value  { @apply mt-1 text-2xl font-bold tracking-tight text-slate-900; }

        /* Pemberitahuan */
        .alert          { @apply mb-5 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm; }
        .alert-success  { @apply border-emerald-200 bg-emerald-50 text-emerald-800; }
        .alert-danger   { @apply border-rose-200 bg-rose-50 text-rose-800; }
        .alert-warning  { @apply border-amber-200 bg-amber-50 text-amber-900; }
        .alert-info     { @apply border-brand-200 bg-brand-50 text-brand-800; }

        /* Keadaan kosong & tab */
        .empty       { @apply py-14 text-center text-sm text-slate-500; }
        .tabs        { @apply flex gap-1 border-b border-slate-200 mb-5 overflow-x-auto; }
        .tab         { @apply -mb-px px-4 py-2.5 text-sm font-medium text-slate-500 border-b-2 border-transparent hover:text-slate-800 whitespace-nowrap; }
        .tab-aktif   { @apply text-brand-800 border-brand-700; }
    }
</style>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
<style>
    [x-cloak] { display: none !important; }
    svg.lucide { stroke-width: 1.75; }
    /* Ukuran bawaan ikon mengikuti teks; kelas w-/h- pada ikon tetap berlaku. */
    :where(svg.lucide) { width: 1.1em; height: 1.1em; flex-shrink: 0; vertical-align: -0.15em; display: inline-block; }
    /* Ikon Font Awesome yang masih tersisa dibuat lebih ringan agar serasi dengan ikon garis. */
    main .fas, main .fa-solid { opacity: .85; }
    #sidebar-nav::-webkit-scrollbar { width: 6px; }
    #sidebar-nav::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 3px; }
    @media print {
        #sidebar, header, footer, .no-print { display: none !important; }
        main { padding: 0 !important; max-width: none !important; }
        .lg\:pl-\[17rem\] { padding-left: 0 !important; }
        .card { box-shadow: none !important; }
    }
</style>
