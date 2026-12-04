@extends('layouts.app')

@section('title', 'Panel Admin - KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#9733; Administrator</span>
            <h1 style="margin: 0;">Dashboard Admin KerjaYuk</h1>
        </div>
        <a href="{{ route('jobs.index') }}" class="btn btn-secondary">Lihat Lowongan Publik</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <ul class="error-list">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="stats-grid stats-grid-5" aria-label="Statistik platform">
        <div class="stat-card">
            <div class="stat-label">Total Pelamar</div>
            <div class="stat-value">{{ $stats['pelamar'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Perusahaan</div>
            <div class="stat-value">{{ $stats['perusahaan'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Lowongan</div>
            <div class="stat-value">{{ $stats['lowongan'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Lamaran</div>
            <div class="stat-value">{{ $stats['lamaran'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Perusahaan Pending</div>
            <div class="stat-value">{{ $stats['pending'] }}</div>
        </div>
    </section>

    <section class="card" style="margin-bottom: 22px;">
        <div class="results-bar">
            <h2 class="section-heading">&#10022; Antrean Verifikasi Perusahaan</h2>
            <span class="results-count">{{ $pendingCompanies->count() }} pending</span>
        </div>

        @if ($pendingCompanies->isEmpty())
            <p class="apply-text" style="margin-bottom: 0;">Semua perusahaan sudah ditinjau. Tidak ada antrean pending saat ini.</p>
        @else
            <div class="stack-form">
                @foreach ($pendingCompanies as $company)
                    <article class="timeline-item">
                        <div class="job-header" style="margin-bottom: 10px;">
                            <div>
                                <strong>{{ $company->nama }}</strong> &middot; {{ $company->lokasi }}
                                <div style="font-size: 0.86rem; color: var(--plum-muted);">
                                    PIC: {{ $company->user?->name }} ({{ $company->user?->email }})
                                </div>
                            </div>
                            <div style="display: flex; gap: 6px; align-items: center;">
                                <a href="{{ route('admin.companies.show', $company->id) }}" class="btn btn-outline btn-sm">Tinjau Detail</a>
                                <span class="badge badge-pending">Pending</span>
                            </div>
                        </div>

                        <div class="table-actions">
                            <form method="POST" action="{{ route('admin.companies.verify', $company->id) }}" class="inline-form">
                                @csrf
                                <input type="hidden" name="decision" value="verified">
                                <button type="submit" class="btn btn-green btn-sm">Setujui (Terverifikasi)</button>
                            </form>

                            <form method="POST" action="{{ route('admin.companies.verify', $company->id) }}" class="inline-form" style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <input
                                    type="text"
                                    name="rejection_reason"
                                    placeholder="Alasan penolakan (wajib)..."
                                    style="padding: 6px 10px; border-radius: 999px; border: 2px solid #e7c9da; font-size: 0.84rem;"
                                    required
                                >
                                <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="card" style="margin-bottom: 22px;">
        <div class="results-bar">
            <h2 class="section-heading">Manajemen Pengguna</h2>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="inline-form" style="display: flex; gap: 8px;">
                <input type="hidden" name="job_q" value="{{ $jobSearch }}">
                <input
                    type="text"
                    name="user_q"
                    value="{{ $userSearch }}"
                    placeholder="Cari nama/email/role..."
                    style="padding: 7px 12px; border-radius: 999px; border: 2px solid #e7c9da;"
                >
                <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td><strong>{{ $u->name }}</strong></td>
                            <td>{{ $u->email }}</td>
                            <td><span class="role-chip">{{ $u->role }}</span></td>
                            <td>
                                <span class="badge {{ $u->is_active ? 'badge-open' : 'badge-closed' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggleActive', $u->id) }}" class="inline-form">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $u->is_active ? 'btn-danger' : 'btn-green' }}">
                                            {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @else
                                    <span style="font-size: 0.84rem; color: var(--plum-muted);">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" style="margin-bottom: 22px;">
        <div class="results-bar">
            <h2 class="section-heading">Moderasi Lowongan</h2>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="inline-form" style="display: flex; gap: 8px;">
                <input type="hidden" name="user_q" value="{{ $userSearch }}">
                <input
                    type="text"
                    name="job_q"
                    value="{{ $jobSearch }}"
                    placeholder="Cari judul/lokasi lowongan..."
                    style="padding: 7px 12px; border-radius: 999px; border: 2px solid #e7c9da;"
                >
                <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Lowongan</th>
                        <th>Perusahaan</th>
                        <th>Status &amp; Visibilitas</th>
                        <th>Moderasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($jobs as $job)
                        <tr>
                            <td><strong>{{ $job->judul }}</strong> ({{ $job->lokasi }})</td>
                            <td>{{ $job->company?->nama ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $job->status === 'buka' ? 'badge-open' : 'badge-closed' }}">
                                    {{ $job->status === 'buka' ? 'Buka' : 'Tutup' }}
                                </span>
                                @if ($job->is_hidden)
                                    <span class="badge badge-rejected">Disembunyikan</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <form method="POST" action="{{ route('admin.jobs.moderate', $job->id) }}" class="inline-form">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="action" value="{{ $job->is_hidden ? 'unhide' : 'hide' }}">
                                        <button type="submit" class="btn btn-secondary btn-sm">
                                            {{ $job->is_hidden ? 'Tampilkan' : 'Sembunyikan' }}
                                        </button>
                                    </form>

                                    @if ($job->status !== 'tutup')
                                        <form method="POST" action="{{ route('admin.jobs.moderate', $job->id) }}" class="inline-form">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="force_close">
                                            <button type="submit" class="btn btn-danger btn-sm">Tutup Paksa</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="results-bar">
            <h2 class="section-heading">Log Aktivitas Admin</h2>
        </div>

        @if ($logs->isEmpty())
            <p class="apply-text" style="margin-bottom: 0;">Belum ada aktivitas admin tercatat.</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Admin</th>
                            <th>Aksi</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('d M Y H:i') }}</td>
                                <td>{{ $log->admin?->name ?? '-' }}</td>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->details }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
