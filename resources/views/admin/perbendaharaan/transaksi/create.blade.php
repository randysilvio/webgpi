@extends('layouts.app')

@section('title', 'Catat Transaksi')

@section('content')
    <x-admin-form title="Catat transaksi · {{ \App\Support\BukuKas::nama($buku) }}" action="{{ route('admin.perbendaharaan.transaksi.store') }}"
        back-route="{{ route('admin.perbendaharaan.transaksi.index') }}" :simpan-lagi="true">
        @include('admin.perbendaharaan.transaksi._form')
    </x-admin-form>
@endsection
