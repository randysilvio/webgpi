@extends('layouts.app')

@section('title', 'Pemilihan Penatua & Diaken')

@section('content')
<div class="page-head">
    <div>
        <h2 class="page-title">Pemilihan Penatua & Diaken</h2>
        <p class="page-sub">Peraturan Khusus No. 5: daftar pemilih disusun otomatis dari anggota sidi, diumumkan 14 hari, disahkan MPK; pencalonan, orientasi, pemungutan suara, dan pentahbisan (masa bakti 5 tahun).</p>
    </div>
</div>

@if($bolehMulai)
    <form method="POST" action="{{ route('admin.pemilihan.store') }}" class="card mb-5">
        @csrf
        <div class="card-body grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
            <div>
                <label class="label">Tahun pemilihan</label>
                <input type="number" name="tahun" value="{{ old('tahun', $tahunUsul) }}" class="input w-full" required>
                @error('tahun')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            @if(\App\Support\Wilayah::level() !== 'jemaat')
                <div>
                    <label class="label">Jemaat</label>
                    <select name="jemaat_id" class="input w-full" required>
                        @foreach(\App\Support\Wilayah::daftarJemaat() as $j)<option value="{{ $j->id }}">{{ $j->nama_jemaat }}</option>@endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="label">Jumlah Penatua dipilih</label>
                <input type="number" name="kuota_penatua" min="0" value="{{ old('kuota_penatua', 0) }}" class="input w-full" required>
            </div>
            <div>
                <label class="label">Jumlah Diaken dipilih</label>
                <input type="number" name="kuota_diaken" min="0" value="{{ old('kuota_diaken', 0) }}" class="input w-full" required>
            </div>
            <div><button class="btn-primary w-full"><i data-lucide="play"></i> Mulai & susun daftar pemilih</button></div>
        </div>
    </form>
@endif

<div class="card overflow-hidden">
    <div class="table-wrap">
        <table class="table-base">
            <thead><tr><th>Tahun</th><th>Jemaat</th><th class="text-right">Pemilih</th><th class="text-right">Calon</th><th>Tahap</th><th></th></tr></thead>
            <tbody>
                @forelse($data as $p)
                    <tr>
                        <td class="font-medium">{{ $p->tahun }}</td>
                        <td>{{ $p->jemaat->nama_jemaat ?? '' }}<div class="text-xs text-slate-400">{{ $p->klasis->nama_klasis ?? '' }}</div></td>
                        <td class="text-right">{{ number_format($p->jumlah_pemilih) }}</td>
                        <td class="text-right">{{ $p->jumlah_calon }}</td>
                        <td><span class="{{ $p->kelas }}">{{ $p->label }}</span></td>
                        <td class="text-right"><a href="{{ route('admin.pemilihan.show', $p) }}" class="btn-ghost btn-sm"><i data-lucide="chevron-right"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-slate-400 py-8">Belum ada pemilihan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $data->links() }}</div>
</div>
@endsection
