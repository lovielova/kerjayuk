@extends('layouts.app')

@section('title', 'Daftar Pelamar - ' . $job->judul)

@section('content')
    <div class="back-row">
        <a href="{{ route('company.dashboard') }}" class="back-link">&larr; Kembali ke Dashboard</a>
    </div>

    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Seleksi Kandidat</span>
            <h1 style="margin: 0 0 4px;">Pelamar: {{ $job->judul }}</h1>
            <p class="company-name" style="margin: 0;">{{ $job->lokasi }} &middot; {{ $job->tipe === 'paruh_waktu' ? 'Paruh Waktu' : 'Magang' }}</p>
        </div>
        <a href="{{ route('jobs.show', $job->id) }}" class="btn btn-secondary">Lihat Halaman Publik</a>
    </div>

    <section class="card">
        @if ($applications->isEmpty())
            <div class="empty-state">
                <h3>Belum ada pelamar untuk lowongan ini</h3>
                <p>Pelamar yang mengunggah CV akan muncul di sini beserta tombol untuk meninjau dan memperbarui status.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pelamar</th>
                            <th>Pesan</th>
                            <th>CV</th>
                            <th>Status Saat Ini</th>
                            <th>Aksi Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($applications as $application)
                            <tr>
                                <td>
                                    <strong>{{ $application->user?->name ?? 'Pelamar' }}</strong>
                                    <div style="font-size: 0.85rem; color: var(--plum-muted);">{{ $application->user?->email }}</div>
                                </td>
                                <td>
                                    {{ $application->pesan ?: '-' }}
                                </td>
                                <td>
                                    <a href="{{ route('applications.cv', $application->id) }}" class="btn btn-outline btn-sm">Unduh CV</a>
                                </td>
                                <td>
                                    <span class="badge badge-{{ strtolower($application->status) }}">
                                        {{ $application->status }}
                                    </span>
                                </td>
                                <td>
                                    @php
                                        $nextSteps = $application->validNextStatuses();
                                    @endphp

                                    @if (empty($nextSteps))
                                        <span style="font-size: 0.85rem; color: var(--plum-muted);">Status final</span>
                                    @else
                                        <div class="table-actions">
                                            @foreach ($nextSteps as $nextStatus)
                                                @php
                                                    $btnClass = match ($nextStatus) {
                                                        \App\Models\Application::STATUS_DITERIMA => 'btn-green',
                                                        \App\Models\Application::STATUS_DITOLAK => 'btn-danger',
                                                        default => 'btn-primary',
                                                    };
                                                    $btnLabel = match ($nextStatus) {
                                                        \App\Models\Application::STATUS_DITINJAU => 'Tinjau (DITINJAU)',
                                                        \App\Models\Application::STATUS_DITERIMA => 'Terima (DITERIMA)',
                                                        \App\Models\Application::STATUS_DITOLAK => 'Tolak (DITOLAK)',
                                                        default => $nextStatus,
                                                    };
                                                @endphp
                                                <form method="POST" action="{{ route('company.applications.status', $application->id) }}" class="inline-form">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="{{ $nextStatus }}">
                                                    <button type="submit" class="btn btn-sm {{ $btnClass }}">
                                                        {{ $btnLabel }}
                                                    </button>
                                                </form>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
