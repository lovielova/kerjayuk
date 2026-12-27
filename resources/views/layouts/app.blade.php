<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'KerjaYuk - Portal Magang & Kerja Paruh Waktu')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="role-{{ auth()->check() ? auth()->user()->role : 'guest' }}">
    <header class="site-header">
        <div class="container navbar">
            <a class="brand" href="{{ route('jobs.index') }}">
                <span class="brand-sticker" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2l2.6 6.4L21 11l-6.4 2.6L12 20l-2.6-6.4L3 11l6.4-2.6L12 2z"/>
                    </svg>
                </span>
                <span>KerjaYuk</span>
            </a>

            <nav class="nav-links" aria-label="Navigasi utama">
                @auth
                    @if (auth()->user()->role === 'pelamar')
                        <a class="nav-link" href="{{ route('pelamar.dashboard') }}">Dashboard</a>
                        <a class="nav-link" href="{{ route('jobs.index') }}">Lowongan</a>
                        <a class="nav-link" href="{{ route('applications.my') }}">Lamaran Saya</a>
                    @elseif (auth()->user()->role === 'perusahaan')
                        <a class="nav-link" href="{{ route('company.dashboard') }}">Dashboard Perusahaan</a>
                        <a class="nav-link" href="{{ route('company.jobs.create') }}">Buat Lowongan</a>
                        <a class="nav-link" href="{{ route('jobs.index') }}">Lowongan Publik</a>
                    @elseif (auth()->user()->role === 'admin')
                        @if (\Illuminate\Support\Facades\Route::has('admin.dashboard'))
                            <a class="nav-link" href="{{ route('admin.dashboard') }}">Panel Admin</a>
                        @endif
                        <a class="nav-link" href="{{ route('jobs.index') }}">Lowongan Publik</a>
                    @endif

                    <a class="nav-link" href="{{ route('profile.edit') }}">Profil &amp; Pengaturan</a>

                    @php
                        $unreadNotificationsCount = auth()->user()->unreadNotifications()->count();
                    @endphp
                    <a class="notif-bell" href="{{ route('notifications.index') }}" aria-label="Notifikasi">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path>
                            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path>
                        </svg>
                        @if ($unreadNotificationsCount > 0)
                            <span class="notif-badge">{{ $unreadNotificationsCount }}</span>
                        @endif
                    </a>

                    <span class="nav-user-pill">
                        {{ auth()->user()->name }}
                        <span class="role-chip">{{ ucfirst(auth()->user()->role) }}</span>
                    </span>

                    <form method="POST" action="{{ route('logout') }}" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
                    </form>
                @else
                    <a class="nav-link" href="{{ route('jobs.index') }}">Lowongan</a>
                    <a class="nav-link" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="container page-main">
        @if (session('status'))
            <div class="alert alert-success" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-error" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p class="footer-brand">
                <span aria-hidden="true">&#10022;</span> KerjaYuk
            </p>
                        <p class="footer-copy">&copy; {{ date('Y') }} KerjaYuk &middot; Portal magang &amp; kerja paruh waktu untuk mahasiswa Indonesia. v1.2</p>
        </div>
    </footer>
</body>
</html>
