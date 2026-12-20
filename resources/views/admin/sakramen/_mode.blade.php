{{-- Pilihan jenis pencatatan: pelayanan baru atau data lama. Variabel: $route, $lama, $params (opsional). --}}
<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    @foreach([false => ['Pelayanan baru', 'Dilayani sekarang. Nomor akta, tempat, dan pendeta wajib diisi.'], true => ['Data lama', 'Sudah dilayani sebelum sistem ini dipakai. Rincian boleh menyusul; dokumen dicetak sebagai Surat Keterangan.']] as $mode => [$judul, $ket])
        <a href="{{ route($route, array_merge($params ?? [], $mode ? ['lama' => 1] : [])) }}"
           class="block rounded-xl border px-4 py-3 transition {{ $lama == $mode ? 'border-brand-600 bg-brand-50 ring-1 ring-brand-600' : 'border-slate-200 hover:border-slate-300' }}">
            <span class="flex items-center gap-2 text-sm font-semibold {{ $lama == $mode ? 'text-brand-800' : 'text-slate-700' }}">
                <span class="w-4 h-4 rounded-full border grid place-items-center {{ $lama == $mode ? 'border-brand-700' : 'border-slate-300' }}">
                    @if($lama == $mode)<span class="w-2 h-2 rounded-full bg-brand-700"></span>@endif
                </span>
                {{ $judul }}
            </span>
            <span class="block mt-1 pl-6 text-xs text-slate-500">{{ $ket }}</span>
        </a>
    @endforeach
</div>
