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
                        @if ($job->isClosingSoon())
                            <span class="badge badge-soon">Segera Tutup</span>
                        @endif
                    </div>
                    <h1 class="detail-title">{{ $job->judul }}</h1>
                    <p class="detail-company">
                        @if ($job->company)
                            <a href="{{ route('companies.show', $job->company->id) }}" class="company-link">{{ $job->company->nama }}</a>
                            @if ($job->company->isVerified())
                                <span class="badge badge-verified" style="margin-left: 6px;">Terverifikasi</span>
                            @endif
                        @else
                            Perusahaan
                        @endif
                    </p>
                </div>

                @if ($job->isClosed())
                    <button type="button" class="btn btn-disabled btn-apply" disabled>Lowongan Tutup</button>
                @elseif (auth()->check() && auth()->user()->role === 'pelamar' && $existingApplication)
                    <a href="{{ route('applications.my') }}" class="btn btn-green btn-apply">Sudah Dilamar</a>
                @elseif (auth()->check() && auth()->user()->role === 'pelamar')
                    <a
                        href="#form-lamar"
                        class="btn btn-primary btn-apply"
                        onclick="var d=document.getElementById('form-lamar'); if(d){ d.open = true; }"
                    >Lamar Sekarang</a>
                @elseif (! auth()->check())
                    <a href="{{ route('login') }}" class="btn btn-primary btn-apply">Masuk untuk Melamar</a>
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
                        <strong><a href="{{ route('companies.show', $job->company->id) }}" class="company-link">{{ $job->company->nama }}</a></strong> &middot; {{ $job->company->lokasi }}
                    </p>
                    @if ($job->company->deskripsi)
                        <p class="description">{{ $job->company->deskripsi }}</p>
                    @endif
                    <div style="margin-top: 12px;">
                        <a href="{{ route('companies.show', $job->company->id) }}" class="btn btn-outline btn-sm">Lihat Profil Perusahaan &rarr;</a>
                    </div>
                </div>
            @endif
        </article>

        <aside class="detail-sidebar">
            <section class="card apply-card">
                <span class="apply-pill">{{ $job->isClosed() ? 'Pendaftaran Tutup' : 'Siap Melamar?' }}</span>
                <h2>Lamaran Kerja</h2>

                @if ($job->isClosed())
                    <p class="apply-text">
                        Lowongan ini sudah melewati batas waktu pendaftaran atau ditutup oleh perusahaan. Yuk cek lowongan aktif lainnya!
                    </p>
                    <button type="button" class="btn btn-disabled btn-block" disabled>Tombol Lamar Nonaktif (Tutup)</button>
                @elseif (! auth()->check())
                    <p class="apply-text">
                        Masuk atau daftar sebagai <strong>pelamar</strong> untuk mengunggah CV PDF (maksimal 2 MB) dan mengirim lamaranmu.
                    </p>
                    <div class="stack-form">
                        <a href="{{ route('login') }}" class="btn btn-primary btn-block">Masuk sebagai Pelamar</a>
                        <a href="{{ route('register') }}" class="btn btn-secondary btn-block">Daftar Akun Baru</a>
                    </div>
                @elseif (auth()->user()->role !== 'pelamar')
                    <p class="apply-text">
                        Kamu sedang masuk sebagai akun <strong>perusahaan</strong>. Hanya akun pelamar yang dapat mengirim lamaran.
                    </p>
                @elseif ($existingApplication)
                    <p class="apply-text">
                        Kamu sudah melamar posisi ini dengan status saat ini:
                        <span class="badge badge-{{ strtolower($existingApplication->status) }}">{{ $existingApplication->status }}</span>
                    </p>
                    <a href="{{ route('applications.my') }}" class="btn btn-green btn-block">Lihat di Lamaran Saya</a>
                @else
                    <p class="apply-text">
                        Kirim CV terbaikmu sebelum <strong>{{ $job->deadline->format('d M Y H:i') }}</strong>. Format wajib <strong>PDF</strong> maksimal <strong>2 MB</strong>.
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-error" role="alert">
                            <ul class="error-list">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <details id="form-lamar" class="apply-details" @if ($errors->any()) open @endif>
                        <summary class="btn btn-primary btn-block">Buka Form Lamaran</summary>

                        <form method="POST" action="{{ route('jobs.apply', $job->id) }}" enctype="multipart/form-data" class="stack-form apply-form-inner">
                            @csrf

                            <div class="field">
                                <label for="cv">Unggah CV (PDF, maks 2 MB)</label>
                                <input id="cv" type="file" name="cv" accept=".pdf,application/pdf" required>
                            </div>

                            <div class="field">
                                <label for="pesan">Pesan untuk Perusahaan (opsional)</label>
                                <textarea
                                    id="pesan"
                                    name="pesan"
                                    placeholder="Ceritakan singkat motivasi atau pengalaman relevanmu..."
                                >{{ old('pesan') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-green btn-block">Kirim Lamaran</button>
                        </form>
                    </details>
                @endif
            </section>

            @if (auth()->check() && auth()->user()->role === 'pelamar')
                <section class="card apply-card" style="margin-top: 16px;">
                    <h3 style="margin: 0 0 8px; font-size: 1rem;">Ada masalah dengan lowongan ini?</h3>
                    @if ($existingReport)
                        <p class="apply-text" style="margin: 0;">
                            Kamu sudah melaporkan lowongan ini. Status:
                            <span class="badge badge-pending">{{ $existingReport->statusLabel() }}</span>
                        </p>
                    @else
                        <details class="apply-details">
                            <summary class="btn btn-outline btn-sm btn-block">Laporkan Lowongan</summary>
                            <form method="POST" action="{{ route('jobs.report', $job->id) }}" class="stack-form apply-form-inner">
                                @csrf
                                <div class="field">
                                    <label for="report_reason">Alasan Pelaporan</label>
                                    <select id="report_reason" name="reason" required>
                                        @foreach (\App\Models\JobReport::REASONS as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="report_description">Keterangan Tambahan (opsional)</label>
                                    <textarea id="report_description" name="description" rows="2" placeholder="Jelaskan detail dugaan pelanggaran..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-danger btn-sm btn-block">Kirim Laporan</button>
                            </form>
                        </details>
                    @endif
                </section>
            @endif
        </aside>
    </div>
@endsection
