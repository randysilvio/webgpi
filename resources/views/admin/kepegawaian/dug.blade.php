@extends('layouts.app')

@section('title', 'Daftar Urut Golongan')

@section('content')
<div class="space-y-6">
    <div class="page-head flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Daftar Urut Golongan (DUG)</h1>
            <p class="page-sub">Pegawai organik aktif diurutkan menurut golongan, lama dalam golongan, pendidikan, masa kerja, dan usia (Peraturan Pokok No. 4 Pasal 9 dan penjelasannya).</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
            <form method="GET">
                <select name="jenis" class="input" onchange="this.form.submit()">
                    <option value="">Semua jenis pegawai</option>
                    @foreach(\App\Models\Pegawai::JENIS_PEGAWAI as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $k }}</option>@endforeach
                </select>
            </form>
            <a href="{{ route('admin.kepegawaian.dug', array_merge(request()->query(), ['cetak' => 1])) }}" target="_blank" class="btn-light"><i data-lucide="printer"></i> Cetak</a>
            <a href="{{ route('admin.kepegawaian.sirkulasi') }}" class="btn-light"><i data-lucide="arrow-left"></i> Sirkulasi</a>
        </div>
    </div>
    <div class="card">
        <div class="table-wrap">
            @include('admin.kepegawaian._tabel-dug', ['cetak' => false])
        </div>
    </div>
    <p class="text-xs text-slate-500">TMT golongan diambil dari Riwayat SK pegawai yang mencatat golongan sekarang. "Dapat diusulkan naik golongan" = telah {{ config('kepegawaian.kenaikan_golongan_tahun') }} tahun dalam golongan terakhir (acuan kenaikan pangkat reguler nasional, PP 99/2000); syarat prestasi dan disiplin (Pasal 9 ayat 4) tetap dinilai MPS.</p>
</div>
@endsection
