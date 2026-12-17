{{-- Tabel Daftar Urut Golongan; dipakai halaman layar dan cetak. --}}
<table class="{{ $cetak ? 'data' : 'table-base' }}">
    <thead><tr><th>No</th><th>Nama / NIPG</th><th>Jenis</th><th>Golongan</th><th>TMT golongan</th><th>Lama dlm gol.</th><th>Jabatan</th><th>Pendidikan</th><th>Masa kerja</th><th>Usia</th><th>Catatan</th></tr></thead>
    <tbody>
        @forelse($daftar as $i => $r)
            @php $p = $r->pegawai; @endphp
            <tr>
                <td class="{{ $cetak ? 'tengah' : '' }}">{{ $i + 1 }}</td>
                <td>@unless($cetak)<a href="{{ route('admin.kepegawaian.pegawai.show', $p->id) }}" class="font-semibold text-slate-900 hover:text-brand-700">@endunless{{ $p->nama_gelar }}@unless($cetak)</a>@endunless
                    @if($p->nipg)<br><small class="text-slate-500">{{ $p->nipg }}</small>@endif</td>
                <td>{{ $p->jenis_pegawai }}</td>
                <td class="font-semibold">{{ $p->golongan_terakhir ?: '-' }}</td>
                <td>{{ $r->tmt_gol?->format('d/m/Y') ?? '-' }}</td>
                <td>{{ \App\Support\Sirkulasi::masa($r->bulan_gol) }}</td>
                <td>{{ $p->jabatan_terakhir ?: '-' }}</td>
                <td>{{ $r->pendidikan ?: '-' }}</td>
                <td>{{ \App\Support\Sirkulasi::masa($r->masa_kerja) }}</td>
                <td>{{ $r->usia ?? '-' }}</td>
                <td>@if($r->pensiun)<span class="{{ $cetak ? '' : 'badge badge-bahaya' }}">Usia pensiun: golongan diproses bersama SK pensiun</span>@elseif($r->naik)<span class="{{ $cetak ? '' : 'badge badge-peringatan' }}">Dapat diusulkan naik golongan</span>@elseif(! $r->tmt_gol && $p->golongan_terakhir)<span class="{{ $cetak ? '' : 'text-xs text-slate-500' }}">SK golongan belum dicatat</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="11" class="{{ $cetak ? 'tengah' : 'empty' }}">Belum ada pegawai organik aktif.</td></tr>
        @endforelse
    </tbody>
</table>
