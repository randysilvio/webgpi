@extends('perbarui-data.layout')

@section('title', 'Terima kasih')
@section('jemaat', $tautan->jemaat->nama_jemaat ?? 'Pembaruan Data Warga')

@section('content')
<div class="card card-body text-center space-y-3">
    <i data-lucide="circle-check" class="w-12 h-12 mx-auto text-green-600"></i>
    <h1 class="text-lg font-semibold text-slate-900">Terima kasih, Tuhan memberkati</h1>
    @if($konfirmasi)
        <p class="text-sm text-slate-600">Data keluarga Bapak/Ibu sudah kami catat sebagai <strong>benar</strong> untuk tahun {{ now()->year }}.</p>
    @else
        <p class="text-sm text-slate-600">{{ $jumlah }} perubahan sudah terkirim dan akan diperiksa oleh kantor jemaat sebelum dicatat.</p>
    @endif
    <a href="{{ route('perbarui-data.show', $tautan->token) }}" class="btn-light inline-flex"><i data-lucide="pencil"></i> Ada yang terlewat? Buka lagi</a>
</div>
@endsection
