@extends('layouts.app')

@section('title', 'KerjaYuk - Portal Magang & Kerja Paruh Waktu Mahasiswa')

@section('content')
    <section class="hero">
        <div class="hero-sparkles" aria-hidden="true">
            <svg class="sparkle sparkle-1" width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l2.4 6.2L21 10.6l-6.6 2.4L12 19.6l-2.4-6.6L3 10.6l6.6-2.4L12 2z"/>
            </svg>
            <svg class="sparkle sparkle-2" width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2l2.4 6.2L21 10.6l-6.6 2.4L12 19.6l-2.4-6.6L3 10.6l6.6-2.4L12 2z"/>
            </svg>
        </div>
        <div class="hero-content">
            <span class="hero-badge">&#10022; Fresh untuk Mahasiswa &amp; Fresh Graduate</span>
            <h1 class="hero-title">Cari magang &amp; kerja paruh waktu yang pas sama jadwal kuliahmu!</h1>
            <p class="hero-subtitle">
                Bangun portofolio dan pengalaman kerja nyata bareng tim yang suportif, jam fleksibel, dan proses lamaran yang simpel.
            </p>
            <div class="hero-highlights">
                <span class="highlight-chip chip-green">&#9733; Magang Terarah</span>
                <span class="highlight-chip chip-yellow">&#10022; Paruh Waktu Fleksibel</span>
                <span class="highlight-chip chip-pink">&#9829; Ramah Mahasiswa</span>
            </div>
        </div>
    </section>

    <section class="filter-card" aria-label="Filter lowongan">
        <form method="GET" action="{{ route('jobs.index') }}" class="filter-form">
            <div class="field">
                <label for="q">Kata Kunci</label>
                <input
                    id="q"
                    type="text"
                    name="q"
                    value="{{ $filters['q'] ?? '' }}"
                    placeholder="Contoh: Backend, Desain, Konten..."
                >
            </div>

            <div class="field">
                <label for="lokasi">Lokasi</label>
                <input
                    id="lokasi"
                    type="text"
                    name="lokasi"
                    value="{{ $filters['lokasi'] ?? '' }}"
                    placeholder="Contoh: Jakarta, Bandung..."
                >
            </div>

            <div class="field">
                <label for="tipe">Tipe Pekerjaan</label>
                <select id="tipe" name="tipe">
                    <option value="">Semua Tipe</option>
                    <option value="magang" @selected(($filters['tipe'] ?? '') === 'magang')>Magang</option>
                    <option value="paruh_waktu" @selected(($filters['tipe'] ?? '') === 'paruh_waktu')>Paruh Waktu</option>
                </select>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Cari Lowongan</button>
                <a href="{{ route('jobs.index') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </section>

    <div class="results-bar">
        <h2 class="section-heading">&#10022; Lowongan Terbaru</h2>
        <span class="results-count">{{ $jobs->count() }} lowongan ditemukan</span>
    </div>

    @if ($jobs->isEmpty())
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m20 20-3.5-3.5"></path>
                    <path d="M9.5 10h.01"></path>
                    <path d="M12.5 10h.01"></path>
                    <path d="M9.5 13a2.2 2.2 0 0 0 3 0"></path>
                </svg>
            </div>
            <h3>Ups, belum ketemu lowongan yang pas nih!</h3>
            <p>Coba ganti kata kunci, pilih kota lain, atau reset filter untuk melihat semua peluang seru yang tersedia.</p>
            <a href="{{ route('jobs.index') }}" class="btn btn-primary">Lihat Semua Lowongan</a>
        </div>
    @else
        <div class="jobs-grid">
            @foreach ($jobs as $job)
                <article class="job-card">
                    <div class="job-card-top">
                        <div class="company-avatar" aria-hidden="true">
                            {{ strtoupper(mb_substr($job->company?->nama ?? 'K', 0, 1)) }}
                        </div>
                        <div class="badges">
                            <span class="badge {{ $job->tipe === 'paruh_waktu' ? 'badge-parttime' : 'badge-intern' }}">
                                {{ $job->tipe === 'paruh_waktu' ? 'Paruh Waktu' : 'Magang' }}
                            </span>
                            <span class="badge {{ $job->status === 'buka' ? 'badge-open' : 'badge-closed' }}">
                                {{ $job->status === 'buka' ? 'Buka' : 'Tutup' }}
                            </span>
                            @if ($job->isClosingSoon())
                                <span class="badge badge-soon">Segera Tutup</span>
                            @endif
                        </div>
                    </div>

                    <div class="job-card-body">
                        <h3 class="job-title">
                            <a href="{{ route('jobs.show', $job->id) }}">{{ $job->judul }}</a>
                        </h3>
                        <p class="company-name">
                            {{ $job->company?->nama ?? 'Perusahaan' }}
                            @if ($job->company?->isVerified())
                                <span class="badge badge-verified" style="margin-left: 6px;">Terverifikasi</span>
                            @endif
                        </p>

                        <div class="meta">
                            <span class="meta-item">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                {{ $job->lokasi }}
                            </span>
                            <span class="meta-item">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="18" height="18" x="3" y="4" rx="2" ry="2"></rect>
                                    <line x1="16" x2="16" y1="2" y2="6"></line>
                                    <line x1="8" x2="8" y1="2" y2="6"></line>
                                    <line x1="3" x2="21" y1="10" y2="10"></line>
                                </svg>
                                Deadline {{ $job->deadline->format('d M Y') }}
                            </span>
                        </div>

                        <p class="description">{{ \Illuminate\Support\Str::limit($job->deskripsi, 130) }}</p>
                    </div>

                    <div class="job-card-footer">
                        @if (auth()->check() && auth()->user()->role === 'pelamar')
                            <form method="POST" action="{{ route('jobs.bookmark', $job->id) }}" class="inline-form">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ in_array($job->id, $bookmarkedIds ?? [], true) ? 'btn-secondary' : 'btn-outline' }}">
                                    {{ in_array($job->id, $bookmarkedIds ?? [], true) ? 'Tersimpan ★' : 'Simpan ☆' }}
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('jobs.show', $job->id) }}" class="btn btn-outline btn-sm">Lihat Detail &rarr;</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
