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
        <div class="job-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
            <div>
                <h2 style="margin: 0 0 4px;">{{ $company->nama }}</h2>
                <p class="company-name" style="margin: 0 0 8px;">Lokasi: {{ $company->lokasi }}</p>
                @if ($company->deskripsi)
                    <p class="description">{{ $company->deskripsi }}</p>
                @else
                    <p class="description">Belum ada deskripsi perusahaan. Tambahkan deskripsi agar mahasiswa makin kenal dengan tim kamu!</p>
                @endif
            </div>
        </div>
    </section>

    <section class="stats-grid" aria-label="Ringkasan lowongan">
        <div class="stat-card">
            <div class="stat-label">Total Lowongan</div>
            <div class="stat-value">{{ $jobs->count() }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Lowongan Aktif (Buka)</div>
            <div class="stat-value">{{ $openJobsCount }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Pelamar Masuk</div>
            <div class="stat-value">{{ $totalApplications }}</div>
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
                            <th>Pelamar</th>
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
                                    <div style="margin-top: 4px;">{{ $job->deadline->format('d M Y H:i') }}</div>
                                </td>
                                <td>
                                    <a href="{{ route('company.jobs.applications', $job->id) }}" class="btn btn-outline btn-sm">
                                        Lihat Pelamar ({{ $job->applications_count }})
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
