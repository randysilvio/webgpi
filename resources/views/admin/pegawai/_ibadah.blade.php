{{-- Tempat beribadah: keanggotaan jemaat, bukan penugasan. Boleh di klasis lain. --}}
@if(\App\Models\Pegawai::adaKolomIbadah())
    @php $ibadah = old('jemaat_ibadah_id', $pegawai->jemaat_ibadah_id ?? null); @endphp
    <div class="col-span-full">
        <label class="label" for="jemaat_ibadah_id">Jemaat Tempat Beribadah</label>
        <select id="jemaat_ibadah_id" name="jemaat_ibadah_id" class="input w-full pilih-cari">
            <option value="">Belum dicatat</option>
            @foreach(\App\Models\Klasis::with(['jemaat' => fn ($q) => $q->orderBy('nama_jemaat')])->orderBy('nama_klasis')->get() as $k)
                <optgroup label="{{ $k->nama_klasis }}">
                    @foreach($k->jemaat as $j)<option value="{{ $j->id }}" @selected((int) $ibadah === $j->id)>{{ $j->nama_jemaat }}</option>@endforeach
                </optgroup>
            @endforeach
        </select>
        <p class="hint">Hanya tempat beribadah. Penempatan Jemaat diisi bila ditugaskan di sana, sedangkan Ketua Majelis Jemaat ditetapkan di menu Struktur Organisasi.</p>
        @include('admin.sakramen._pilih')
        @error('jemaat_ibadah_id') <p class="field-error">{{ $message }}</p> @enderror
    </div>
@endif
