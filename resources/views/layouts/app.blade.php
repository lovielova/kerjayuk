<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'KerjaYuk - Portal Magang & Kerja Paruh Waktu')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <header class="site-header">
        <div class="container navbar">
            <a class="brand" href="{{ route('jobs.index') }}">
                <span class="brand-mark" aria-hidden="true"></span>
                <span>KerjaYuk</span>
            </a>

            <nav class="nav-links" aria-label="Navigasi utama">
                <a class="nav-link" href="{{ route('jobs.index') }}">Jelajahi Lowongan</a>
                <span class="nav-pill">Untuk Mahasiswa</span>
            </nav>
        </div>
    </header>

    <main class="container page-main">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p class="footer-brand">KerjaYuk</p>
            <p class="footer-copy">&copy; {{ date('Y') }} KerjaYuk &middot; Portal magang &amp; kerja paruh waktu untuk mahasiswa Indonesia.</p>
        </div>
    </footer>
</body>
</html>
