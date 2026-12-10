{{-- Kotak pilihan yang bisa dicari (Select2) untuk daftar anggota yang panjang. --}}
@once
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <style>
            .select2-container .select2-selection--single { height: 40px; border-color: #e2e8f0; border-radius: .5rem; box-shadow: 0 1px 2px rgba(15,23,42,.05); }
            .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 38px; padding-left: 12px; font-size: .875rem; color: #1e293b; }
            .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; }
            .select2-container--default.select2-container--focus .select2-selection--single,
            .select2-container--default.select2-container--open .select2-selection--single { border-color: #3d5f95; }
            .select2-dropdown { border-color: #e2e8f0; border-radius: .5rem; overflow: hidden; font-size: .875rem; }
            .select2-container--default .select2-results__option--highlighted[aria-selected] { background: #1b2f51; }
        </style>
    @endpush
    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script>
            $(function () {
                $('.pilih-cari').select2({ width: '100%', language: { noResults: () => 'Tidak ditemukan' } });
            });
        </script>
    @endpush
@endonce
