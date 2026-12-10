@php
    $setting = $setting ?? \App\Models\Setting::first();
    $namaSitus = $setting->site_name ?? 'Sinode GPI Papua';
    $logo = ($setting->logo_path ?? null) && Storage::disk('public')->exists($setting->logo_path) ? Storage::url($setting->logo_path) : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14306e">
    <title>Masuk · {{ $namaSitus }}</title>
    @if($logo)<link rel="icon" href="{{ $logo }}">@endif
    @include('layouts.partials.tema')
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,700..900&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-white font-sans text-slate-700 antialiased">
    <div class="min-h-screen grid lg:grid-cols-2">
        {{-- Panel identitas --}}
        <aside class="relative hidden lg:flex flex-col justify-between overflow-hidden p-12 text-white" style="background: #14306e">
            @if($background)
                <img src="{{ $background }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                <div class="absolute inset-0" style="background: linear-gradient(0deg, rgba(8,20,52,.92), rgba(8,20,52,.35))"></div>
            @else
                <div class="absolute inset-0" style="background: radial-gradient(110% 80% at 90% 0%, #23479a 0%, #14306e 50%, #0b1838 100%)"></div>
                <div class="absolute inset-x-0 bottom-0 h-1" style="background: #c8102e"></div>
            @endif
            <a href="{{ route('home') }}" class="relative flex items-center gap-3">
                @if($logo)<img src="{{ $logo }}" alt="" class="h-10 w-10 rounded-full bg-white object-contain">@endif
                <span class="font-semibold">{{ $namaSitus }}</span>
            </a>
            <div class="relative max-w-md">
                <p class="text-[44px] font-black leading-[1.05] tracking-[-0.02em]" style="font-family: Archivo, sans-serif; font-stretch: 88%">Sistem informasi manajemen gereja</p>
                <p class="mt-4 text-white/70 leading-relaxed">Pendataan jemaat, sakramen, perbendaharaan, kepegawaian, dan administrasi persuratan dalam satu tempat.</p>
            </div>
            <p class="relative text-xs text-white/50">&copy; {{ date('Y') }} {{ $namaSitus }}</p>
        </aside>

        {{-- Formulir --}}
        <main class="flex items-center justify-center px-6 py-12">
            <div class="w-full max-w-sm">
                <a href="{{ route('home') }}" class="lg:hidden mb-10 flex items-center gap-3">
                    @if($logo)<img src="{{ $logo }}" alt="" class="h-10 w-10 rounded-full object-contain">@endif
                    <span class="font-semibold text-slate-900">{{ $namaSitus }}</span>
                </a>
                {{ $slot }}
            </div>
        </main>
    </div>
    @include('layouts.partials.ikon')
</body>
</html>
