{{-- Halaman galat. Berdiri sendiri: tidak memakai basis data atau CDN agar tetap tampil saat sistem bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | Sinode GPI Papua</title>
    <style>
        body { margin: 0; min-height: 100vh; font-family: Archivo, Arial, sans-serif; color: #15171c; background: #fff; }
        .stola { height: 8px; background: #c8102e; border-bottom: 2px solid #d9b24a; }
        main { max-width: 34rem; padding: 14vh 1.5rem 3rem; margin: 0 auto; }
        img { width: 64px; height: 64px; }
        h1 { margin: 1.5rem 0 .5rem; font-size: 1.75rem; line-height: 1.2; }
        p { margin: 0; line-height: 1.6; color: #434956; }
        nav { margin-top: 1.75rem; display: flex; flex-wrap: wrap; gap: .75rem 1.5rem; align-items: center; }
        a { color: #14306e; font-weight: 600; }
        a.utama { padding: .7rem 1.1rem; border-radius: 3px; background: #14306e; color: #fff; text-decoration: none; }
        a:focus-visible { outline: 2px solid #23479a; outline-offset: 2px; }
        small { display: block; margin-top: 2.5rem; color: #565d6b; }
    </style>
</head>
<body>
    <div class="stola"></div>
    <main>
        <img src="{{ asset('aplikasi/ikon-192.png') }}" alt="Logo GPI Papua">
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <nav>
            <a class="utama" href="{{ url('/') }}">Ke beranda</a>
            <a href="javascript:history.back()">Kembali ke halaman sebelumnya</a>
        </nav>
        <small>Kode galat @yield('code')</small>
    </main>
</body>
</html>
