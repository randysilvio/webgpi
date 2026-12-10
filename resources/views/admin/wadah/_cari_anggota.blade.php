{{-- Kotak cari anggota jemaat (nama / NIK) via AJAX. Param: $nilai (id), $teks (label terpilih). --}}
<select id="anggota_jemaat_id" name="anggota_jemaat_id" class="input">
    @if($nilai)
        <option value="{{ $nilai }}" selected>{{ $teks ?: 'Anggota #'.$nilai }}</option>
    @endif
</select>
@include('admin.sakramen._pilih')
@push('scripts')
    <script>
        $(function () {
            $('#anggota_jemaat_id').select2({
                width: '100%',
                allowClear: true,
                placeholder: 'Cari nama atau NIK anggota',
                minimumInputLength: 2,
                language: { inputTooShort: () => 'Ketik minimal 2 huruf', noResults: () => 'Tidak ditemukan', searching: () => 'Mencari...' },
                ajax: { url: @js(route('admin.anggota-jemaat.search')), dataType: 'json', delay: 250, data: p => ({ q: p.term }), processResults: d => ({ results: d }) }
            });
        });
    </script>
@endpush
