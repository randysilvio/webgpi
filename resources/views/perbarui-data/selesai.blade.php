@extends('perbarui-data.layout')

@section('title', 'Terima kasih')
@section('jemaat', $tautan->jemaat->nama_jemaat ?? 'Pembaruan Data Warga')

@section('content')
<div class="alert alert-success !block space-y-3 !p-6">
    <h1 class="text-lg font-semibold text-slate-900">Terima kasih, Tuhan memberkati</h1>
    @if($konfirmasi)
        <p class="text-sm ">Data keluarga Bapak/Ibu sudah kami catat sebagai <strong>benar</strong> untuk tahun {{ now()->year }}.</p>
    @else
        <p class="text-sm ">{{ $jumlah }} perubahan sudah terkirim dan akan diperiksa oleh kantor jemaat sebelum dicatat.</p>
    @endif
    <a href="{{ route('perbarui-data.show', $tautan->token) }}" class="btn-light inline-flex">Ada yang terlewat? Buka lagi</a>
</div>
@endsection
