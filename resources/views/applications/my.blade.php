@extends('layouts.app')

@section('title', 'Lamaran Saya - KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Pantau Progresmu</span>
            <h1 style="margin: 0;">Lamaran Saya</h1>
        </div>
        <a href="{{ route('jobs.index') }}" class="btn btn-secondary">Cari Lowongan Lain</a>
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

                        @if ($application->pesan)
                            <p class="description"><strong>Pesan:</strong> {{ $application->pesan }}</p>
                        @endif
                    </div>

                    <div class="job-card-footer">
                        <a href="{{ route('applications.cv', $application->id) }}" class="btn btn-outline btn-sm">Unduh CV Saya</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
