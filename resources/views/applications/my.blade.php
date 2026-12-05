@extends('layouts.app')

@section('title', 'Lamaran Saya - KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Pantau Progresmu</span>
            <h1 style="margin: 0;">Lamaran Saya</h1>
        </div>
        <div class="dashboard-actions">
            <a href="{{ route('pelamar.dashboard') }}" class="btn btn-secondary">Dashboard Pelamar</a>
            <a href="{{ route('jobs.index') }}" class="btn btn-primary">Cari Lowongan Lain</a>
        </div>
    </div>

    @if ($applications->isEmpty())
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">&#10022;</div>
            <h3>Kamu belum mengirim lamaran</h3>
            <p>Yuk jelajahi lowongan magang atau kerja paruh waktu yang cocok buat jadwal kuliahmu!</p>
            <a href="{{ route('jobs.index') }}" class="btn btn-primary">Jelajahi Lowongan</a>
        </div>
    @else
        <div class="jobs-grid">
            @foreach ($applications as $application)
                <article class="job-card">
                    <div class="job-card-top">
                        <div class="company-avatar" aria-hidden="true">
                            {{ strtoupper(mb_substr($application->job?->company?->nama ?? 'K', 0, 1)) }}
                        </div>
                        <div class="badges">
                            <span class="badge badge-{{ strtolower($application->status) }}">
                                {{ $application->status }}
                            </span>
                        </div>
                    </div>

                    <div class="job-card-body">
                        <h2 class="job-title">
                            @if ($application->job)
                                <a href="{{ route('jobs.show', $application->job->id) }}">{{ $application->job->judul }}</a>
                            @else
                                Lowongan tidak tersedia
                            @endif
                        </h2>
                        <p class="company-name">{{ $application->job?->company?->nama ?? 'Perusahaan' }}</p>

                        <div class="meta">
                            <span class="meta-item">Lokasi: {{ $application->job?->lokasi ?? '-' }}</span>
                            <span class="meta-item">Dikirim: {{ $application->created_at->format('d M Y H:i') }}</span>
                        </div>

                        @php
                            $step = match ($application->status) {
                                \App\Models\Application::STATUS_DIKIRIM => 1,
                                \App\Models\Application::STATUS_DITINJAU => 2,
                                \App\Models\Application::STATUS_DITERIMA, \App\Models\Application::STATUS_DITOLAK => 3,
                                default => 1,
                            };
                        @endphp
                        <div class="status-timeline" style="margin-bottom: 12px;">
                            <span class="timeline-step {{ $step >= 1 ? 'is-done' : '' }}">1. Dikirim</span>
                            <span class="timeline-step {{ $step >= 2 ? 'is-done' : '' }}">2. Ditinjau</span>
                            <span class="timeline-step {{ $step >= 3 ? ($application->status === 'DITOLAK' ? 'is-rejected' : 'is-done') : '' }}">
                                3. {{ $application->status === 'DITOLAK' ? 'Ditolak' : 'Diterima' }}
                            </span>
                        </div>

                        @if ($application->status === \App\Models\Application::STATUS_DITERIMA)
                            <div class="alert alert-success" style="padding: 8px 12px; margin-bottom: 10px; box-shadow: none;">
                                Selamat, kamu diterima! Buka detail untuk melihat tindak lanjut.
                            </div>
                        @endif

                        @if ($application->pesan)
                            <p class="description"><strong>Pesan:</strong> {{ $application->pesan }}</p>
                        @endif
                    </div>

                    <div class="job-card-footer">
                        <a href="{{ route('applications.cv', $application->id) }}" class="btn btn-outline btn-sm">Unduh CV Saya</a>
                        <a href="{{ route('applications.show', $application->id) }}" class="btn btn-primary btn-sm">Detail &amp; Pesan</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
