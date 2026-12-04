<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'KerjaYuk - Portal Magang & Kerja Paruh Waktu')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <a class="brand" href="{{ route('jobs.index') }}">KerjaYuk</a>
            <span class="tagline">Portal Magang &amp; Kerja Paruh Waktu Mahasiswa</span>
        </div>
    </header>

    <main class="container">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            &copy; {{ date('Y') }} KerjaYuk
        </div>
    </footer>
</body>
</html>
