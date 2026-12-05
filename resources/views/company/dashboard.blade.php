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
            <div style="flex: 1; min-width: 260px;">
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                    <h2 style="margin: 0;">{{ $company->nama }}</h2>
                    @if ($company->verification_status === \App\Models\Company::VERIFICATION_VERIFIED)
                        <span class="badge badge-verified">Terverifikasi &#10003;</span>
                    @elseif ($company->verification_status === \App\Models\Company::VERIFICATION_REJECTED)
                        <span class="badge badge-rejected">Verifikasi Ditolak</span>
                    @elseif ($company->verification_status === \App\Models\Company::VERIFICATION_REVISION)
                        <span class="badge badge-revision">Perlu Perbaikan</span>
                    @else
                        <span class="badge badge-pending">Menunggu Verifikasi</span>
                    @endif
                </div>
                <p class="company-name" style="margin: 0 0 6px;">
                    Lokasi: {{ $company->lokasi }}
                    @if ($company->nib)
                        &middot; NIB: <strong>{{ $company->nib }}</strong>
                    @endif
                    @if ($company->industri)
                        &middot; {{ $company->industri }}
                    @endif
                </p>
                <p class="description" style="margin: 0;">{{ $company->deskripsi ?: 'Belum ada deskripsi perusahaan.' }}</p>
                <div style="display: flex; flex-wrap: wrap; gap: 12px; margin-top: 8px; font-size: 0.88rem; color: var(--plum-muted);">
                    <span>PIC: <strong>{{ $company->pic_nama ?: $company->user?->name }}</strong> ({{ $company->pic_jabatan ?: '-' }})</span>
                    @if ($company->pic_phone)
                        <span>Telp PIC: <strong>{{ $company->pic_phone }}</strong></span>
                    @endif
                    @if ($safeWebsite = \App\Models\Company::safeUrl($company->website))
                        <a href="{{ $safeWebsite }}" target="_blank" rel="noopener noreferrer">Website Resmi &nearr;</a>
                    @endif
                    @if ($company->latestDocument)
                        <a href="{{ route('company.documents.download', $company->latestDocument->id) }}">Unduh Dokumen Legalitas ({{ $company->latestDocument->original_name }})</a>
                    @endif
                </div>
                @if ($company->verification_status === \App\Models\Company::VERIFICATION_PENDING)
                    <p class="apply-text" style="margin: 8px 0 0;">
                        Perusahaanmu sedang menunggu verifikasi admin. Kamu tetap bisa menyiapkan lowongan, tetapi lowongan baru akan tampil publik setelah diverifikasi.
                    </p>
                @elseif (in_array($company->verification_status, [\App\Models\Company::VERIFICATION_REJECTED, \App\Models\Company::VERIFICATION_REVISION], true))
                    <div class="alert alert-error" style="margin: 12px 0 0;">
                        <strong>{{ $company->verification_status === \App\Models\Company::VERIFICATION_REVISION ? 'Catatan Perbaikan dari Admin:' : 'Alasan Penolakan:' }}</strong>
                        {{ $company->rejection_reason ?: 'Mohon lengkapi data verifikasi perusahaan dan dokumen legalitas PDF.' }}
                    </div>
                @endif
            </div>
        </div>

        @if ($company->canResubmit())
            <div style="margin-top: 18px; padding-top: 18px; border-top: 2px dashed var(--border);">
                <h3 class="section-heading" style="margin-bottom: 10px;">Ajukan Ulang Verifikasi Perusahaan</h3>
                @if ($errors->any())
                    <div class="alert alert-error" role="alert" style="margin-bottom: 12px;">
                        <ul class="error-list">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form method="POST" action="{{ route('company.resubmit') }}" enctype="multipart/form-data" class="stack-form">
                    @csrf
                    <div class="form-row-2">
                        <div class="field">
                            <label for="resubmit_nama">Nama Perusahaan *</label>
                            <input id="resubmit_nama" type="text" name="nama" value="{{ old('nama', $company->nama) }}" required>
                        </div>
                        <div class="field">
                            <label for="resubmit_nib">NIB (13 Digit) *</label>
                            <input id="resubmit_nib" type="text" name="nib" value="{{ old('nib', $company->nib) }}" maxlength="13" required>
                        </div>
                    </div>
                    <div class="form-row-2">
                        <div class="field">
                            <label for="resubmit_industri">Industri *</label>
                            <input id="resubmit_industri" type="text" name="industri" value="{{ old('industri', $company->industri) }}" required>
                        </div>
                        <div class="field">
                            <label for="resubmit_lokasi">Kota / Lokasi *</label>
                            <input id="resubmit_lokasi" type="text" name="lokasi" value="{{ old('lokasi', $company->lokasi) }}" required>
                        </div>
                    </div>
                    <div class="field">
                        <label for="resubmit_alamat">Alamat Lengkap *</label>
                        <input id="resubmit_alamat" type="text" name="alamat" value="{{ old('alamat', $company->alamat) }}" required>
                    </div>
                    <div class="form-row-2">
                        <div class="field">
                            <label for="resubmit_website">Website (http/https) *</label>
                            <input id="resubmit_website" type="url" name="website" value="{{ old('website', $company->website) }}" required>
                        </div>
                        <div class="field">
                            <label for="resubmit_linkedin">LinkedIn / Media Sosial</label>
                            <input id="resubmit_linkedin" type="url" name="linkedin_url" value="{{ old('linkedin_url', $company->linkedin_url) }}">
                        </div>
                    </div>
                    <div class="form-row-2">
                        <div class="field">
                            <label for="resubmit_pic_nama">Nama PIC *</label>
                            <input id="resubmit_pic_nama" type="text" name="pic_nama" value="{{ old('pic_nama', $company->pic_nama ?: $company->user?->name) }}" required>
                        </div>
                        <div class="field">
                            <label for="resubmit_pic_jabatan">Jabatan PIC *</label>
                            <input id="resubmit_pic_jabatan" type="text" name="pic_jabatan" value="{{ old('pic_jabatan', $company->pic_jabatan) }}" required>
                        </div>
                    </div>
                    <div class="form-row-2">
                        <div class="field">
                            <label for="resubmit_pic_phone">Nomor Telepon PIC *</label>
                            <input id="resubmit_pic_phone" type="text" name="pic_phone" value="{{ old('pic_phone', $company->pic_phone) }}" required>
                        </div>
                        <div class="field">
                            <label for="resubmit_legal_document">Unggah Dokumen Legalitas Baru (PDF maks 2 MB)</label>
                            <input id="resubmit_legal_document" type="file" name="legal_document" accept=".pdf,application/pdf">
                        </div>
                    </div>
                    <div class="field">
                        <label for="resubmit_notes">Catatan Perbaikan untuk Admin (opsional)</label>
                        <input id="resubmit_notes" type="text" name="resubmit_notes" value="{{ old('resubmit_notes') }}" placeholder="Contoh: NIB dan dokumen PDF terbaru sudah dilengkapi.">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">Ajukan Ulang Verifikasi</button>
                    </div>
                </form>
            </div>
        @endif

        @if ($company->verificationEvents->isNotEmpty())
            <div style="margin-top: 16px; padding-top: 14px; border-top: 1.5px solid var(--border);">
                <h3 style="margin: 0 0 8px; font-size: 0.95rem;">Riwayat Verifikasi</h3>
                <ul class="timeline-list">
                    @foreach ($company->verificationEvents->take(5) as $event)
                        <li class="timeline-item">
                            <strong>{{ $event->actionLabel() }}</strong>
                            <span style="color: var(--plum-muted); font-size: 0.85rem;">&middot; {{ $event->created_at?->format('d M Y H:i') }}</span>
                            @if ($event->notes)
                                <div style="font-size: 0.88rem; margin-top: 2px;">{{ $event->notes }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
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
