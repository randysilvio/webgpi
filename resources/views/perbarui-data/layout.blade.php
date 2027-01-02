<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'Pembaruan Data Warga') | GPI Papua</title>
    @include('layouts.partials.tema')
    @include('layouts.partials.gaya-utama')
</head>
<body class="bg-white font-sans text-slate-800 antialiased">
    <header class="relative bg-brand-800 text-white pl-5">
        <span class="stola absolute inset-y-0 left-0 w-5" aria-hidden="true"></span>
        <div class="max-w-2xl mx-auto px-4 py-4 flex items-center gap-3">
            @php $logo = \App\Support\Kop::logo(); @endphp
            @if($logo)<img src="{{ $logo }}" alt="" class="h-10 w-10 rounded-full bg-white p-0.5">@endif
            <div>
                <p class="text-sm text-white/80">{{ \App\Support\Kop::NAMA_GEREJA }}</p>
                <p class="font-semibold">@yield('jemaat', 'Pembaruan Data Warga')</p>
            </div>
        </div>
    </header>
    <main class="max-w-2xl mx-auto px-4 py-6">
        @yield('content')
    </main>
    <footer class="max-w-2xl mx-auto px-4 pb-8 text-sm text-slate-600">
        <a href="{{ route('pelindungan-data') }}" target="_blank" class="underline">Pelindungan data pribadi</a>
    </footer>
    @include('layouts.partials.ikon')
</body>
</html>
