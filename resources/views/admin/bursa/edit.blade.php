@extends('layouts.app')

@section('title', 'Ubah Dokumen Teologi & Liturgi')

@section('content')
    <x-admin-form
        title="Ubah Dokumen: {{ $bursa->judul_dokumen }}"
        action="{{ route('admin.bursa.update', $bursa) }}"
        method="PUT"
        back-route="{{ route('admin.bursa.index') }}"
    >
        @include('admin.bursa._form')
    </x-admin-form>
@endsection
