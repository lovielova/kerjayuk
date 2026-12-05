@extends('layouts.app')

@section('title', 'Dashboard Pelamar - KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Ruang Karier Mahasiswa</span>
            <h1 style="margin: 0;">Halo, {{ $user->name }}!</h1>
        </div>
        <div class="dashboard-actions">
            <a href="{{ route('profile.edit') }}" class="btn btn-secondary">Lengkapi Profil ({{ $completion }}%)</a>
            <a href="{{ route('jobs.index') }}" class="btn btn-primary">Jelajahi Lowongan</a>
        </div>
    </div>

    <section class="stats-grid stats-grid-4" aria-label="Ringkasan status lamaran">
        <div class="stat-card">
            <div class="stat-label">Dikirim</div>
            <div class="stat-value">{{ $statusCounts[\App\Models\Application::STATUS_DIKIRIM] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Ditinjau</div>
            <div class="stat-value">{{ $statusCounts[\App\Models\Application::STATUS_DITINJAU] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Diterima</div>
            <div class="stat-value">{{ $statusCounts[\App\Models\Application::STATUS_DITERIMA] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Ditolak</div>
            <div class="stat-value">{{ $statusCounts[\App\Models\Application::STATUS_DITOLAK] }}</div>
        </div>
    </section>

    <section class="card completion-card" style="margin-bottom: 22px;">
        <div class="results-bar" style="margin-bottom: 10px;">
            <h2 class="section-heading">Kelengkapan Profil</h2>
            <span class="results-count">{{ $completion }}% Lengkap</span>
        </div>
        <div class="progress-track" role="progressbar" aria-valuenow="{{ $completion }}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-fill" style="width: {{ $completion }}%;"></div>
        </div>
    </section>

    <section class="card" style="margin-bottom: 22px;">
        <div class="results-bar">
            <h2 class="section-heading">&#10022; Timeline Lamaran Terbaru</h2>
            <a href="{{ route('applications.my') }}" class="btn btn-outline btn-sm">Lihat Semua Lamaran</a>
        </div>

        @if ($applications->isEmpty())
            <div class="empty-state">
                <h3>Belum ada lamaran dikirim</h3>
                <p>Mulai lamar posisi magang atau paruh waktu yang menarik perhatianmu!</p>
                <a href="{{ route('jobs.index') }}" class="btn btn-primary">Cari Lowongan</a>
            </div>
        @else
            <div class="stack-form">
                @foreach ($applications->take(5) as $application)
                    <div class="timeline-item">
                        <div class="job-header" style="margin-bottom: 8px;">
                            <div>
                                <strong>
                                    @if ($application->job)
                                        <a href="{{ route('jobs.show', $application->job->id) }}" class="company-link">{{ $application->job->judul }}</a>
                                    @else
                                        Lowongan tidak tersedia
                                    @endif
                                </strong>
                                <div class="company-name" style="margin: 2px 0 0;">{{ $application->job?->company?->nama ?? 'Perusahaan' }}</div>
                            </div>
                            <div class="badges">
                                <span class="badge badge-{{ strtolower($application->status) }}">{{ $application->status }}</span>
                                <a href="{{ route('applications.show', $application->id) }}" class="btn btn-outline btn-sm">Detail</a>
                            </div>
                        </div>

                        @php
                            $step = match ($application->status) {
                                \App\Models\Application::STATUS_DIKIRIM => 1,
                                \App\Models\Application::STATUS_DITINJAU => 2,
                                \App\Models\Application::STATUS_DITERIMA, \App\Models\Application::STATUS_DITOLAK => 3,
                                default => 1,
                            };
                        @endphp
                        <div class="status-timeline" aria-label="Timeline status lamaran">
                            <span class="timeline-step {{ $step >= 1 ? 'is-done' : '' }}">1. Dikirim</span>
                            <span class="timeline-step {{ $step >= 2 ? 'is-done' : '' }}">2. Ditinjau</span>
                            <span class="timeline-step {{ $step >= 3 ? ($application->status === 'DITOLAK' ? 'is-rejected' : 'is-done') : '' }}">
                                3. {{ $application->status === 'DITOLAK' ? 'Ditolak' : 'Diterima' }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <div class="settings-grid">
        <section class="card">
            <div class="results-bar">
                <h2 class="section-heading">Lowongan Tersimpan</h2>
                <span class="results-count">{{ $bookmarkedJobs->count() }}</span>
            </div>

            @if ($bookmarkedJobs->isEmpty())
                <p class="apply-text">Belum ada lowongan yang disimpan. Klik tombol Simpan pada kartu lowongan untuk menyimpannya di sini.</p>
            @else
                <div class="stack-form">
                    @foreach ($bookmarkedJobs as $job)
                        <div class="timeline-item">
                            <div class="job-header">
                                <div>
                                    <strong><a href="{{ route('jobs.show', $job->id) }}" class="company-link">{{ $job->judul }}</a></strong>
                                    <div class="company-name" style="margin: 2px 0 0;">{{ $job->company?->nama ?? 'Perusahaan' }} &middot; {{ $job->lokasi }}</div>
                                </div>
                                <form method="POST" action="{{ route('jobs.bookmark', $job->id) }}" class="inline-form">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card">
            <div class="results-bar">
                <h2 class="section-heading">Rekomendasi Terbaru</h2>
                <a href="{{ route('jobs.index') }}" class="btn btn-outline btn-sm">Semua</a>
            </div>

            @if ($recommendedJobs->isEmpty())
                <p class="apply-text">Belum ada rekomendasi baru saat ini.</p>
            @else
                <div class="stack-form">
                    @foreach ($recommendedJobs as $job)
                        <div class="timeline-item">
                            <div class="job-header">
                                <div>
                                    <strong><a href="{{ route('jobs.show', $job->id) }}" class="company-link">{{ $job->judul }}</a></strong>
                                    <div class="company-name" style="margin: 2px 0 0;">{{ $job->company?->nama ?? 'Perusahaan' }} &middot; {{ $job->lokasi }}</div>
                                </div>
                                <span class="badge {{ $job->tipe === 'paruh_waktu' ? 'badge-parttime' : 'badge-intern' }}">
                                    {{ $job->tipe === 'paruh_waktu' ? 'Paruh Waktu' : 'Magang' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
