@extends('layouts.admin')

@section('title', 'Ringkasan Admin - KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#9733; Administrator</span>
            <h1 style="margin: 0;">Dashboard Admin KerjaYuk</h1>
        </div>
        <div class="table-actions">
            <a href="{{ route('admin.verifications') }}" class="btn btn-primary btn-sm">Antrean Verifikasi ({{ $stats['pending'] }})</a>
            <a href="{{ route('admin.companies.export') }}" class="btn btn-secondary btn-sm">Ekspor CSV Perusahaan</a>
        </div>
    </div>

    <section class="stats-grid stats-grid-5" aria-label="Statistik platform">
        <div class="stat-card">
            <div class="stat-label">Total Pelamar</div>
            <div class="stat-value">{{ $stats['pelamar'] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Perusahaan ({{ $stats['verified_companies'] }} verified)</div>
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
            <div class="stat-label">Menunggu / Revisi</div>
            <div class="stat-value">{{ $stats['pending'] + $stats['revision'] }}</div>
        </div>
    </section>

    <div class="settings-grid" style="margin-bottom: 22px;">
        <section class="card">
            <div class="results-bar" style="margin-bottom: 10px;">
                <h2 class="section-heading">Pendaftaran Pengguna (14 Hari)</h2>
                <span class="results-count">{{ $dailyUsers['total'] }} baru</span>
            </div>
            <div class="chart-bars" role="img" aria-label="Grafik pendaftaran pengguna 14 hari terakhir">
                @foreach ($dailyUsers['days'] as $day)
                    @php
                        $pct = $dailyUsers['max'] > 0 ? max(8, (int) round(($day['count'] / $dailyUsers['max']) * 100)) : 8;
                    @endphp
                    <div class="chart-col" title="{{ $day['date'] }}: {{ $day['count'] }}">
                        <span class="chart-val">{{ $day['count'] }}</span>
                        <div class="chart-track">
                            <div class="chart-fill chart-fill-pink" style="height: {{ $day['count'] === 0 ? 4 : $pct }}%;"></div>
                        </div>
                        <span class="chart-lbl">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card">
            <div class="results-bar" style="margin-bottom: 10px;">
                <h2 class="section-heading">Lamaran Masuk (14 Hari)</h2>
                <span class="results-count">{{ $dailyApplications['total'] }} lamaran</span>
            </div>
            <div class="chart-bars" role="img" aria-label="Grafik lamaran masuk 14 hari terakhir">
                @foreach ($dailyApplications['days'] as $day)
                    @php
                        $pct = $dailyApplications['max'] > 0 ? max(8, (int) round(($day['count'] / $dailyApplications['max']) * 100)) : 8;
                    @endphp
                    <div class="chart-col" title="{{ $day['date'] }}: {{ $day['count'] }}">
                        <span class="chart-val">{{ $day['count'] }}</span>
                        <div class="chart-track">
                            <div class="chart-fill chart-fill-green" style="height: {{ $day['count'] === 0 ? 4 : $pct }}%;"></div>
                        </div>
                        <span class="chart-lbl">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="card" style="margin-bottom: 22px;">
        <div class="results-bar">
            <h2 class="section-heading">&#10022; Antrean Verifikasi Terlama</h2>
            <a href="{{ route('admin.verifications') }}" class="btn btn-outline btn-sm">Lihat Semua Antrean &rarr;</a>
        </div>

        @if ($pendingQueue->isEmpty())
            <div class="empty-state" style="padding: 28px;">
                <h3>Antrean verifikasi kosong</h3>
                <p style="margin-bottom: 0;">Semua permohonan perusahaan sudah selesai ditinjau.</p>
            </div>
        @else
            <div class="stack-form">
                @foreach ($pendingQueue as $company)
                    @php
                        $isStale = $company->created_at && $company->created_at->lte(now()->subDays(2));
                    @endphp
                    <article class="timeline-item">
                        <div class="job-header" style="margin-bottom: 6px;">
                            <div>
                                <strong>{{ $company->nama }}</strong> &middot; {{ $company->lokasi }}
                                <div style="font-size: 0.85rem; color: var(--plum-muted);">
                                    NIB: {{ $company->nib ?: '-' }} &middot; PIC: {{ $company->user?->email }} &middot; Masuk {{ $company->created_at?->format('d M Y') }}
                                </div>
                            </div>
                            <div class="table-actions">
                                @if ($isStale)
                                    <span class="badge badge-rejected">&gt; 2 hari</span>
                                @endif
                                <span class="badge {{ $company->verification_status === \App\Models\Company::VERIFICATION_REVISION ? 'badge-revision' : 'badge-pending' }}">
                                    {{ $company->verificationLabel() }}
                                </span>
                                <a href="{{ route('admin.companies.show', $company->id) }}" class="btn btn-primary btn-sm">Tinjau Detail</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="card">
        <div class="results-bar">
            <h2 class="section-heading">10 Aktivitas Admin Terbaru</h2>
            <a href="{{ route('admin.logs.index') }}" class="btn btn-outline btn-sm">Lihat Semua Log &rarr;</a>
        </div>

        @if ($logs->isEmpty())
            <div class="empty-state" style="padding: 28px;">
                <h3>Belum ada log aktivitas</h3>
                <p style="margin-bottom: 0;">Tindakan verifikasi, moderasi, dan ekspor akan tercatat di sini.</p>
            </div>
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
