@extends('layouts.app')

@section('title', $company->nama . ' - Profil Perusahaan KerjaYuk')

@section('content')
    <div class="back-row">
        <a href="{{ route('jobs.index') }}" class="back-link">&larr; Kembali ke Daftar Lowongan</a>
    </div>

    <section class="card" style="margin-bottom: 22px;">
        <div class="detail-header" style="margin-bottom: 16px;">
            <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
                <div class="company-avatar company-avatar-lg" aria-hidden="true">
                    {{ strtoupper(mb_substr($company->nama, 0, 1)) }}
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <h1 class="detail-title" style="margin-bottom: 4px;">{{ $company->nama }}</h1>
                        @if ($company->isVerified())
                            <span class="badge badge-verified">Terverifikasi &#10003;</span>
                        @endif
                    </div>
                    <p class="detail-company">{{ $company->lokasi }}</p>
                </div>
            </div>
        </div>

        <div class="detail-meta-strip" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));">
            <div class="detail-meta-box">
                <span class="meta-label">Industri</span>
                <span class="meta-value">{{ $company->industri ?: 'Umum' }}</span>
            </div>
            <div class="detail-meta-box">
                <span class="meta-label">Ukuran Tim</span>
                <span class="meta-value">{{ $company->ukuran ?: '-' }}</span>
            </div>
            <div class="detail-meta-box">
                <span class="meta-label">Kontak</span>
                <span class="meta-value">{{ $company->kontak ?: '-' }}</span>
            </div>
            <div class="detail-meta-box">
                <span class="meta-label">Website</span>
                <span class="meta-value">
                    @if ($safeWebsite = \App\Models\Company::safeUrl($company->website))
                        <a href="{{ $safeWebsite }}" target="_blank" rel="noopener noreferrer">{{ $safeWebsite }}</a>
                    @else
                        -
                    @endif
                </span>
            </div>
        </div>

        <div class="detail-section" style="margin-top: 12px; padding-top: 16px;">
            <h2>Tentang {{ $company->nama }}</h2>
            <p class="description">{{ $company->deskripsi ?: 'Perusahaan belum menambahkan deskripsi lengkap.' }}</p>
        </div>
    </section>

    <div class="results-bar">
        <h2 class="section-heading">&#10022; Lowongan dari {{ $company->nama }}</h2>
        <span class="results-count">{{ $jobs->count() }} lowongan</span>
    </div>

    @if ($jobs->isEmpty())
        <div class="empty-state">
            <h3>Belum ada lowongan aktif dari perusahaan ini</h3>
            <p>Coba cek lagi nanti atau jelajahi lowongan seru dari perusahaan lainnya.</p>
            <a href="{{ route('jobs.index') }}" class="btn btn-primary">Lihat Lowongan Lain</a>
        </div>
    @else
        <div class="jobs-grid">
            @foreach ($jobs as $job)
                <article class="job-card">
                    <div class="job-card-top">
                        <div class="company-avatar" aria-hidden="true">
                            {{ strtoupper(mb_substr($company->nama, 0, 1)) }}
                        </div>
                        <div class="badges">
                            <span class="badge {{ $job->tipe === 'paruh_waktu' ? 'badge-parttime' : 'badge-intern' }}">
                                {{ $job->tipe === 'paruh_waktu' ? 'Paruh Waktu' : 'Magang' }}
                            </span>
                            <span class="badge {{ $job->status === 'buka' ? 'badge-open' : 'badge-closed' }}">
                                {{ $job->status === 'buka' ? 'Buka' : 'Tutup' }}
                            </span>
                        </div>
                    </div>

                    <div class="job-card-body">
                        <h3 class="job-title">
                            <a href="{{ route('jobs.show', $job->id) }}">{{ $job->judul }}</a>
                        </h3>
                        <p class="company-name">{{ $job->lokasi }} &middot; Deadline {{ $job->deadline->format('d M Y') }}</p>
                        <p class="description">{{ \Illuminate\Support\Str::limit($job->deskripsi, 120) }}</p>
                    </div>

                    <div class="job-card-footer">
                        <a href="{{ route('jobs.show', $job->id) }}" class="btn btn-outline">Lihat Detail &rarr;</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
