{{-- Alasan status Tidak Aktif (variabel Alpine: status; $anggota boleh null). --}}
@if(\App\Support\Sensus::adaKolomAlasan())
    @php $alasan = old('alasan_tidak_aktif', $anggota?->alasan_tidak_aktif); @endphp
    <div x-show="status === 'Tidak Aktif'" x-cloak class="mt-2" x-data="{ alasan: @js($alasan ?? '') }">
        <div class="grid grid-cols-2 gap-2">
            <div><label class="label">Alasan</label>
                <select name="alasan_tidak_aktif" class="input w-full" x-model="alasan">
                    <option value="">Lainnya</option>
                    @foreach(\App\Models\AnggotaJemaat::ALASAN_TIDAK_AKTIF as $p)<option value="{{ $p }}">{{ $p }}</option>@endforeach
                </select>@error('alasan_tidak_aktif')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div x-show="alasan === 'Merantau'"><label class="label">Kota merantau</label>
                <input type="text" name="tempat_rantau" value="{{ old('tempat_rantau', $anggota?->tempat_rantau) }}" class="input w-full" maxlength="100"></div>
        </div>
        <p class="text-xs text-slate-500 mt-1">Tetap tercatat bersama keluarganya, tetapi tidak masuk hitungan jiwa dan sentralisasi.</p>
    </div>
@endif
