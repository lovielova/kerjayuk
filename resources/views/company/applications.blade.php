@extends('layouts.app')

@section('title', 'Pipeline Pelamar - ' . $job->judul)

@section('content')
    <div class="back-row">
        <a href="{{ route('company.dashboard') }}" class="back-link">&larr; Kembali ke Dashboard</a>
    </div>

    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Pipeline Kandidat</span>
            <h1 style="margin: 0 0 4px;">Pelamar: {{ $job->judul }}</h1>
            <p class="company-name" style="margin: 0;">{{ $job->lokasi }} &middot; {{ $job->tipe === 'paruh_waktu' ? 'Paruh Waktu' : 'Magang' }}</p>
        </div>
        <a href="{{ route('jobs.show', $job->id) }}" class="btn btn-secondary">Lihat Halaman Publik</a>
    </div>

    <section class="filter-card" aria-label="Filter dan cari pelamar">
        <form method="GET" action="{{ route('company.jobs.applications', $job->id) }}" class="filter-form" style="grid-template-columns: 1.5fr 1fr auto;">
            <div class="field">
                <label for="q">Cari Pelamar</label>
                <input
                    id="q"
                    type="text"
                    name="q"
                    value="{{ $filters['q'] ?? '' }}"
                    placeholder="Nama, email, atau kata kunci pesan..."
                >
            </div>

            <div class="field">
                <label for="status">Filter Status</label>
                <select id="status" name="status">
                    <option value="">Semua Status</option>
                    <option value="DIKIRIM" @selected(($filters['status'] ?? '') === 'DIKIRIM')>Dikirim</option>
                    <option value="DITINJAU" @selected(($filters['status'] ?? '') === 'DITINJAU')>Ditinjau</option>
                    <option value="DITERIMA" @selected(($filters['status'] ?? '') === 'DITERIMA')>Diterima</option>
                    <option value="DITOLAK" @selected(($filters['status'] ?? '') === 'DITOLAK')>Ditolak</option>
                </select>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('company.jobs.applications', $job->id) }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </section>

    @php
        $columns = [
            \App\Models\Application::STATUS_DIKIRIM => 'Dikirim',
            \App\Models\Application::STATUS_DITINJAU => 'Ditinjau',
            \App\Models\Application::STATUS_DITERIMA => 'Diterima',
            \App\Models\Application::STATUS_DITOLAK => 'Ditolak',
        ];
    @endphp

    @if ($applications->isEmpty())
        <div class="empty-state">
            <h3>Belum ada pelamar yang sesuai</h3>
            <p>Pelamar yang mengunggah CV akan muncul di pipeline 4 tahap ini.</p>
        </div>
    @else
        <section class="pipeline-grid" aria-label="Pipeline lamaran">
            @foreach ($columns as $statusKey => $columnTitle)
                @php $items = $pipeline[$statusKey] ?? collect(); @endphp
                <div class="pipeline-col">
                    <div class="pipeline-col-header">
                        <h2>{{ $columnTitle }}</h2>
                        <span class="badge badge-{{ strtolower($statusKey) }}">{{ $items->count() }}</span>
                    </div>

                    <div class="stack-form">
                        @forelse ($items as $application)
                            <article class="pipeline-card">
                                <div style="margin-bottom: 8px;">
                                    <strong>{{ $application->user?->name ?? 'Pelamar' }}</strong>
                                    <div style="font-size: 0.84rem; color: var(--plum-muted);">{{ $application->user?->email }}</div>
                                </div>

                                @if ($application->pesan)
                                    <p class="description" style="font-size: 0.86rem; margin-bottom: 10px;">{{ $application->pesan }}</p>
                                @endif

                                <div class="table-actions" style="margin-bottom: 8px;">
                                    <a href="{{ route('applications.cv', $application->id) }}" class="btn btn-outline btn-sm">Unduh CV</a>
                                    <a href="{{ route('applications.show', $application->id) }}" class="btn btn-secondary btn-sm">
                                        {{ $application->status === \App\Models\Application::STATUS_DITERIMA ? 'Tindak Lanjut & Pesan' : 'Pesan' }}
                                    </a>
                                </div>

                                @php $nextSteps = $application->validNextStatuses(); @endphp
                                @if (empty($nextSteps))
                                    <div style="font-size: 0.82rem; font-weight: 700; color: var(--plum-muted);">Status final</div>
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
                            </article>
                        @empty
                            <p class="apply-text" style="font-size: 0.84rem;">Belum ada kandidat di tahap ini.</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </section>
    @endif
@endsection
