@extends('layouts.app')

@section('title', $job->judul . ' - KerjaYuk')

@section('content')
    <div class="back-row">
        <a href="{{ route('jobs.index') }}" class="back-link">&larr; Kembali ke Daftar Lowongan</a>
    </div>

    <div class="detail-layout">
        <article class="detail-main card">
            <div class="detail-header">
                <div class="detail-title-wrap">
                    <div class="badges" style="margin-bottom: 10px;">
                        <span class="badge {{ $job->tipe === 'paruh_waktu' ? 'badge-parttime' : 'badge-intern' }}">
                            {{ $job->tipe === 'paruh_waktu' ? 'Paruh Waktu' : 'Magang' }}
                        </span>
                        <span class="badge {{ $job->status === 'buka' ? 'badge-open' : 'badge-closed' }}">
                            {{ $job->status === 'buka' ? 'Buka' : 'Tutup' }}
                        </span>
                    </div>
                    <h1 class="detail-title">{{ $job->judul }}</h1>
                    <p class="detail-company">{{ $job->company?->nama ?? 'Perusahaan' }}</p>
                </div>

                @if ($job->status === 'buka')
                    <a href="#cara-lamar" class="btn btn-primary btn-apply">Lamar Sekarang</a>
                @else
                    <span class="btn btn-disabled" aria-disabled="true">Lowongan Ditutup</span>
                @endif
            </div>

            <div class="detail-meta-strip">
                <div class="detail-meta-box">
                    <span class="meta-label">Lokasi</span>
                    <span class="meta-value">{{ $job->lokasi }}</span>
                </div>
                <div class="detail-meta-box">
                    <span class="meta-label">Tipe</span>
                    <span class="meta-value">{{ $job->tipe === 'paruh_waktu' ? 'Paruh Waktu' : 'Magang' }}</span>
                </div>
                <div class="detail-meta-box">
                    <span class="meta-label">Batas Lamaran</span>
                    <span class="meta-value">{{ $job->deadline->format('d M Y, H:i') }}</span>
                </div>
            </div>

            <div class="detail-section">
                <h2>Deskripsi Pekerjaan</h2>
                <p class="description">{{ $job->deskripsi }}</p>
            </div>

            @if ($job->company)
                <div class="detail-section company-box">
                    <h2>Tentang Perusahaan</h2>
                    <p class="company-box-title">
                        <strong>{{ $job->company->nama }}</strong> &middot; {{ $job->company->lokasi }}
                    </p>
                    @if ($job->company->deskripsi)
                        <p class="description">{{ $job->company->deskripsi }}</p>
                    @endif
                </div>
            @endif
        </article>

        <aside class="detail-sidebar">
            <section id="cara-lamar" class="card apply-card">
                <span class="apply-pill">{{ $job->status === 'buka' ? 'Siap Melamar?' : 'Pendaftaran Selesai' }}</span>
                <h2>Cara Melamar</h2>

                @if ($job->status === 'buka')
                    <p class="apply-text">
                        Kirim lamaran terbaikmu sebelum <strong>{{ $job->deadline->format('d M Y H:i') }}</strong>. Pastikan CV kamu rapi dan ringkas!
                    </p>
                    <ul class="apply-steps">
                        <li>Siapkan CV dalam format <strong>PDF</strong> (maksimal <strong>2 MB</strong>).</li>
                        <li>Masuk sebagai akun <strong>pelamar</strong> untuk mendapatkan token API.</li>
                        <li>Kirim CV ke endpoint <code>POST /api/jobs/{{ $job->id }}/apply</code>.</li>
                    </ul>
                    <a href="#cara-lamar" class="btn btn-primary btn-block">Lamar Posisi Ini</a>
                @else
                    <p class="apply-text">
                        Lowongan ini sudah melewati batas waktu pendaftaran atau ditutup oleh perusahaan. Yuk cek lowongan aktif lainnya!
                    </p>
                    <a href="{{ route('jobs.index') }}" class="btn btn-secondary btn-block">Cari Lowongan Lain</a>
                @endif
            </section>
        </aside>
    </div>
@endsection
