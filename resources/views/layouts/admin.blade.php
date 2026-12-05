<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Admin - KerjaYuk')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="role-admin">
    <header class="site-header">
        <div class="container navbar">
            <a class="brand" href="{{ route('admin.dashboard') }}">
                <span class="brand-sticker" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                </span>
                <span>KerjaYuk Admin</span>
            </a>

            <nav class="nav-links" aria-label="Navigasi atas admin">
                <a class="nav-link" href="{{ route('jobs.index') }}">Lowongan Publik</a>

                @php
                    $unreadNotificationsCount = auth()->user()?->unreadNotifications()->count() ?? 0;
                    $pendingCountBadge = \App\Models\Company::where('verification_status', \App\Models\Company::VERIFICATION_PENDING)->count();
                    $newReportsBadge = \Illuminate\Support\Facades\Schema::hasTable('job_reports')
                        ? \Illuminate\Support\Facades\DB::table('job_reports')->where('status', 'baru')->count()
                        : 0;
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
                    <span class="role-chip">Admin</span>
                </span>

                <form method="POST" action="{{ route('logout') }}" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <div class="container admin-shell">
        <aside class="admin-sidebar card" aria-label="Menu Panel Admin">
            <div class="admin-sidebar-head">
                <span class="hero-badge" style="margin-bottom: 4px;">&#9733; Panel Kendali</span>
                <p style="margin: 0; font-size: 0.85rem; color: var(--plum-muted); font-weight: 700;">Kelola verifikasi &amp; moderasi KerjaYuk.</p>
            </div>

            <nav class="admin-nav">
                <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                    <span>Ringkasan</span>
                </a>
                <a href="{{ route('admin.verifications') }}" class="admin-nav-link {{ request()->routeIs('admin.verifications') ? 'is-active' : '' }}">
                    <span>Verifikasi</span>
                    @if ($pendingCountBadge > 0)
                        <span class="admin-nav-count">{{ $pendingCountBadge }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.companies.index') }}" class="admin-nav-link {{ request()->routeIs('admin.companies.*') ? 'is-active' : '' }}">
                    <span>Perusahaan</span>
                </a>
                <a href="{{ route('admin.users.index') }}" class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                    <span>Pengguna</span>
                </a>
                <a href="{{ route('admin.jobs.index') }}" class="admin-nav-link {{ request()->routeIs('admin.jobs.*') ? 'is-active' : '' }}">
                    <span>Lowongan</span>
                </a>
                <a href="{{ route('admin.reports.index') }}" class="admin-nav-link {{ request()->routeIs('admin.reports.*') ? 'is-active' : '' }}">
                    <span>Laporan</span>
                    @if ($newReportsBadge > 0)
                        <span class="admin-nav-count">{{ $newReportsBadge }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.logs.index') }}" class="admin-nav-link {{ request()->routeIs('admin.logs.*') ? 'is-active' : '' }}">
                    <span>Log Aktivitas</span>
                </a>
                <a href="{{ route('admin.settings.edit') }}" class="admin-nav-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}">
                    <span>Pengaturan</span>
                </a>
            </nav>
        </aside>

        <main class="admin-content">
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
    </div>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p class="footer-brand"><span aria-hidden="true">&#10022;</span> KerjaYuk Admin</p>
            <p class="footer-copy">&copy; {{ date('Y') }} KerjaYuk &middot; Portal magang &amp; kerja paruh waktu untuk mahasiswa Indonesia.</p>
        </div>
    </footer>
</body>
</html>
