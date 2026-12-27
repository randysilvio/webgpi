@extends('errors.minimal')

@section('title', 'Akses tidak diizinkan')
@section('code', '403')
@section('message', in_array($exception->getMessage(), ['', 'This action is unauthorized.', 'User does not have the right roles.', 'User does not have the right permissions.'], true) ? 'Akun Anda tidak memiliki izin untuk membuka halaman ini. Hubungi admin bila Anda memerlukannya.' : $exception->getMessage())
