@php
    $setting = $setting ?? \App\Models\Setting::first();
    $namaSitus = $setting->site_name ?? 'Sinode GPI Papua';
    $logo = ($setting->logo_path ?? null) && Storage::disk('public')->exists($setting->logo_path) ? Storage::url($setting->logo_path) : asset('aplikasi/ikon-192.png');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14306e">
    <title>Masuk | {{ $namaSitus }}</title>
    <link rel="icon" href="{{ $logo }}">
    @include('layouts.partials.tema')
    <link rel="preload" href="{{ asset('aset/huruf/marcellus-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <style>main :is(h1, h2) { font-family: Marcellus, serif; font-weight: 400 !important; font-size: 34px !important; }</style>
    @include('layouts.partials.gerak-publik', ['bagian' => 'gaya'])
    @include('layouts.partials.gaya-utama')
</head>
<body class="min-h-screen bg-white font-sans text-slate-700 antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
        {{-- Identitas: kain stola yang mengalir --}}
        <aside class="relative overflow-hidden text-brand-800 px-6 py-6 sm:px-14 lg:px-14 lg:py-12 flex lg:flex-col lg:justify-between" style="background: #f0f3fa">
            <canvas data-kain="masuk" style="position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none" aria-hidden="true"></canvas>
            @include('layouts.partials.kain-stola')
            <a href="{{ route('home') }}" class="relative flex items-center gap-4">
                <img src="{{ $logo }}" alt="" class="h-12 w-12 lg:h-16 lg:w-16 rounded-full bg-white object-contain">
                <span class="leading-snug text-xl" style="font-family: Marcellus, serif">{{ $namaSitus }}</span>
            </a>
            <div class="relative hidden lg:block max-w-sm">
                <p class="text-[42px] leading-[1.12]" style="font-family: Marcellus, serif">Sistem informasi manajemen gereja</p>
                <p class="mt-4 text-slate-600 leading-relaxed">Pendataan jemaat, sakramen, perbendaharaan, kepegawaian, dan persuratan untuk pelayan di jemaat, klasis, dan sinode.</p>
            </div>
        </aside>

        <main class="flex items-start lg:items-center px-6 py-10 sm:px-14 lg:px-24">
            <div class="w-full max-w-sm">
                {{ $slot }}
            </div>
        </main>
    </div>
    <span id="isi-siap" hidden></span>
    @include('layouts.partials.ikon')
</body>
</html>
