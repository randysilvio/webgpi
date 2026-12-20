@extends('layouts.app')

@section('title', 'Registrasi Dokumen Teologi & Liturgi')

@section('content')
    <x-admin-form
        title="Formulir Unggah Dokumen Resmi Bidang 1"
        action="{{ route('admin.bursa.store') }}"
        back-route="{{ route('admin.bursa.index') }}"
    >
        @include('admin.bursa._form')
    </x-admin-form>
@endsection
