@extends('layouts.app')

@section('title', 'Ubah Transaksi')

@section('content')
    <x-admin-form title="Ubah transaksi" action="{{ route('admin.perbendaharaan.transaksi.update', $trx->id) }}" method="PUT"
        back-route="{{ route('admin.perbendaharaan.transaksi.index', ['tahun' => $trx->tanggal_transaksi->year]) }}">
        <p class="text-sm text-slate-500">Dicatat {{ $trx->created_at?->translatedFormat('d F Y H:i') }}{{ $trx->creator ? ' oleh '.$trx->creator->name : '' }}. Perubahan langsung menyesuaikan realisasi anggaran.</p>
        @include('admin.perbendaharaan.transaksi._form')
    </x-admin-form>
@endsection
