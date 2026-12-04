@extends('layouts.app')

@section('title', 'Dashboard Perusahaan - KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Portal Rekrutmen</span>
            <h1 style="margin: 0;">Dashboard Perusahaan</h1>
        </div>
        <div class="dashboard-actions">
            <a href="{{ route('company.profile.edit') }}" class="btn btn-secondary">Edit Profil Perusahaan</a>
            <a href="{{ route('company.jobs.create') }}" class="btn btn-primary">+ Buat Lowongan</a>
        </div>
    </div>

    <section class="card" style="margin-bottom: 20px;">
        <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
            <div class="company-avatar company-avatar-lg" aria-hidden="true">
                {{ strtoupper(mb_substr($company->nama, 0, 1)) }}
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                    <h2 style="margin: 0;">{{ $company->nama }}</h2>
                    @if ($company->verification_status === \App\Models\Company::VERIFICATION_VERIFIED)
                        <span class="badge badge-verified">Terverifikasi &#10003;</span>
                    @elseif ($company->verification_status === \App\Models\Company::VERIFICATION_REJECTED)
                        <span class="badge badge-rejected">Verifikasi Ditolak</span>
                    @else
                        <span class="badge badge-pending">Menunggu Verifikasi</span>
                    @endif
                </div>
                <p class="company-name" style="margin: 0 0 6px;">Lokasi: {{ $company->lokasi }}</p>
                <p class="description" style="margin: 0;">{{ $company->deskripsi ?: 'Belum ada deskripsi perusahaan.' }}</p>
                @if ($company->verification_status === \App\Models\Company::VERIFICATION_PENDING)
                    <p class="apply-text" style="margin: 8px 0 0;">
                        Perusahaanmu sedang menunggu verifikasi admin. Kamu tetap bisa menyiapkan lowongan, tetapi lowongan baru akan tampil publik setelah diverifikasi.
                    </p>
                @elseif ($company->verification_status === \App\Models\Company::VERIFICATION_REJECTED && $company->rejection_reason)
                    <p class="apply-text" style="margin: 8px 0 0; color: var(--rose-dark);">
                        <strong>Alasan penolakan:</strong> {{ $company->rejection_reason }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    <section class="stats-grid stats-grid-4" aria-label="Ringkasan statistik rekrutmen">
        <div class="stat-card">
            <div class="stat-label">Lowongan Aktif</div>
            <div class="stat-value">{{ $openJobsCount }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Lowongan Tutup</div>
            <div class="stat-value">{{ $closedJobsCount }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Pelamar</div>
            <div class="stat-value">{{ $totalApplications }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pelamar Baru (Dikirim)</div>
            <div class="stat-value">{{ $newApplicantsCount }}</div>
        </div>
    </section>

    <section class="stats-grid stats-grid-4" style="margin-top: -8px;" aria-label="Statistik pelamar per status">
        <div class="stat-card">
            <div class="stat-label">Status Dikirim</div>
            <div class="stat-value">{{ $statusCounts[\App\Models\Application::STATUS_DIKIRIM] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Status Ditinjau</div>
            <div class="stat-value">{{ $statusCounts[\App\Models\Application::STATUS_DITINJAU] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Status Diterima</div>
            <div class="stat-value">{{ $statusCounts[\App\Models\Application::STATUS_DITERIMA] }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Status Ditolak</div>
            <div class="stat-value">{{ $statusCounts[\App\Models\Application::STATUS_DITOLAK] }}</div>
        </div>
    </section>

    <section class="card">
        <div class="results-bar">
            <h2 class="section-heading">Daftar Lowongan Saya</h2>
        </div>

        @if ($jobs->isEmpty())
            <div class="empty-state">
                <h3>Belum ada lowongan dibuat</h3>
                <p>Buat lowongan magang atau kerja paruh waktu pertamamu untuk mulai menerima CV mahasiswa.</p>
                <a href="{{ route('company.jobs.create') }}" class="btn btn-primary">Buat Lowongan Pertama</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Judul Lowongan</th>
                            <th>Tipe &amp; Lokasi</th>
                            <th>Deadline &amp; Status</th>
                            <th>Pipeline Pelamar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jobs as $job)
                            <tr>
                                <td>
                                    <strong>{{ $job->judul }}</strong>
                                </td>
                                <td>
                                    <span class="badge {{ $job->tipe === 'paruh_waktu' ? 'badge-parttime' : 'badge-intern' }}">
                                        {{ $job->tipe === 'paruh_waktu' ? 'Paruh Waktu' : 'Magang' }}
                                    </span>
                                    <div style="margin-top: 4px;">{{ $job->lokasi }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $job->status === 'buka' ? 'badge-open' : 'badge-closed' }}">
                                        {{ $job->status === 'buka' ? 'Buka' : 'Tutup' }}
                                    </span>
                                    @if ($job->isClosingSoon())
                                        <span class="badge badge-soon">Segera Tutup</span>
                                    @endif
                                    <div style="margin-top: 4px;">{{ $job->deadline->format('d M Y H:i') }}</div>
                                </td>
                                <td>
                                    <a href="{{ route('company.jobs.applications', $job->id) }}" class="btn btn-outline btn-sm">
                                        Pipeline ({{ $job->applications_count }})
                                    </a>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('company.jobs.edit', $job->id) }}" class="btn btn-secondary btn-sm">Ubah</a>
                                        <form method="POST" action="{{ route('company.jobs.destroy', $job->id) }}" class="inline-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
