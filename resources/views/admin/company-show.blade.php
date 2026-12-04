@extends('layouts.admin')

@section('title', 'Tinjau Perusahaan: ' . $company->nama . ' - Admin KerjaYuk')

@section('content')
    <div class="back-row" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <a href="{{ route('admin.dashboard') }}" class="back-link">&larr; Kembali ke Dashboard Admin</a>
        <a href="{{ route('companies.show', $company->id) }}" class="btn btn-outline btn-sm" target="_blank" rel="noopener noreferrer">Pratinjau Halaman Publik &nearr;</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <ul class="error-list">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card" style="margin-bottom: 20px;">
        <div class="job-header" style="margin-bottom: 14px;">
            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                <div class="company-avatar company-avatar-lg" aria-hidden="true">
                    {{ strtoupper(mb_substr($company->nama, 0, 1)) }}
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <h1 style="margin: 0; font-size: 1.55rem;">{{ $company->nama }}</h1>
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
                    <p class="company-name" style="margin: 4px 0 0;">
                        Terdaftar {{ $company->created_at?->format('d M Y H:i') }} &middot; Akun: {{ $company->user?->email }}
                    </p>
                </div>
            </div>
        </div>

        <div class="detail-meta-strip" style="grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));">
            <div class="detail-meta-box">
                <span class="meta-label">NIB (13 Digit)</span>
                <span class="meta-value">{{ $company->nib ?: '-' }}</span>
            </div>
            <div class="detail-meta-box">
                <span class="meta-label">Industri</span>
                <span class="meta-value">{{ $company->industri ?: '-' }}</span>
            </div>
            <div class="detail-meta-box">
                <span class="meta-label">Kota / Lokasi</span>
                <span class="meta-value">{{ $company->lokasi ?: '-' }}</span>
            </div>
            <div class="detail-meta-box">
                <span class="meta-label">PIC</span>
                <span class="meta-value">{{ $company->pic_nama ?: $company->user?->name }} ({{ $company->pic_jabatan ?: '-' }})</span>
            </div>
            <div class="detail-meta-box">
                <span class="meta-label">Telepon PIC</span>
                <span class="meta-value">{{ $company->pic_phone ?: ($company->kontak ?: '-') }}</span>
            </div>
            <div class="detail-meta-box">
                <span class="meta-label">Website Resmi</span>
                <span class="meta-value">
                    @if ($safeWebsite = \App\Models\Company::safeUrl($company->website))
                        <a href="{{ $safeWebsite }}" target="_blank" rel="noopener noreferrer">{{ $safeWebsite }} &nearr;</a>
                    @else
                        -
                    @endif
                </span>
            </div>
            <div class="detail-meta-box">
                <span class="meta-label">LinkedIn / Sosial</span>
                <span class="meta-value">
                    @if ($safeLinkedin = \App\Models\Company::safeUrl($company->linkedin_url))
                        <a href="{{ $safeLinkedin }}" target="_blank" rel="noopener noreferrer">{{ $safeLinkedin }} &nearr;</a>
                    @else
                        -
                    @endif
                </span>
            </div>
            <div class="detail-meta-box">
                <span class="meta-label">Ukuran Tim</span>
                <span class="meta-value">{{ $company->ukuran ?: '-' }}</span>
            </div>
        </div>

        <div style="margin-top: 14px;">
            <p style="margin: 0 0 6px;"><strong>Alamat Lengkap:</strong> {{ $company->alamat ?: '-' }}</p>
            <p class="description" style="margin: 0;"><strong>Deskripsi:</strong> {{ $company->deskripsi ?: 'Belum ada deskripsi.' }}</p>
        </div>

        @if ($company->rejection_reason)
            <div class="alert alert-error" style="margin: 14px 0 0;">
                <strong>Alasan / Catatan untuk Perusahaan:</strong> {{ $company->rejection_reason }}
            </div>
        @endif
    </section>

    <div class="settings-grid" style="margin-bottom: 20px;">
        <section class="card">
            <div class="results-bar" style="margin-bottom: 12px;">
                <h2 class="section-heading">Pemeriksaan Otomatis</h2>
                <span class="results-count">
                    {{ $checklist['summary']['lulus'] }} lulus &middot;
                    {{ $checklist['summary']['peringatan'] }} peringatan &middot;
                    {{ $checklist['summary']['gagal'] }} gagal
                </span>
            </div>

            <div class="checklist-stack">
                @foreach ($checklist['checks'] as $check)
                    <div class="checklist-row checklist-{{ $check['status'] }}">
                        <div>
                            <strong>{{ $check['label'] }}</strong>
                            <div style="font-size: 0.85rem; color: var(--plum-muted); margin-top: 2px;">{{ $check['detail'] }}</div>
                        </div>
                        <span class="badge checklist-badge-{{ $check['status'] }}">{{ $check['status_label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card">
            <div class="results-bar" style="margin-bottom: 12px;">
                <h2 class="section-heading">Dokumen Legalitas</h2>
                <span class="results-count">{{ $company->documents->count() }} berkas</span>
            </div>

            @if ($company->documents->isEmpty())
                <div class="empty-state" style="padding: 24px;">
                    <h3>Belum ada dokumen legalitas</h3>
                    <p style="margin-bottom: 0;">Perusahaan belum mengunggah berkas NIB / legalitas PDF.</p>
                </div>
            @else
                <div class="stack-form">
                    @foreach ($company->documents as $doc)
                        @php $hasFile = $documentAvailability[$doc->id] ?? false; @endphp
                        <div class="doc-card">
                            <div>
                                <strong>{{ $doc->original_name }}</strong>
                                <div style="font-size: 0.84rem; color: var(--plum-muted);">
                                    {{ $doc->formattedSize() }} &middot; Diunggah {{ $doc->uploaded_at?->format('d M Y H:i') }}
                                </div>
                                @unless ($hasFile)
                                    <div style="font-size: 0.8rem; color: var(--rose-dark); margin-top: 2px;">
                                        Metadata demo seeder (berkas fisik belum diunggah).
                                    </div>
                                @endunless
                            </div>
                            <div class="table-actions">
                                @if ($hasFile)
                                    <a href="{{ route('company.documents.download', ['id' => $doc->id, 'inline' => 1]) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Lihat</a>
                                    <a href="{{ route('company.documents.download', $doc->id) }}" class="btn btn-outline btn-sm">Unduh</a>
                                @else
                                    <span class="badge badge-pending">Seed Demo</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <div class="settings-grid" style="margin-bottom: 20px;">
        <section class="card">
            <h2 class="section-heading" style="margin-bottom: 12px;">Keputusan Verifikasi Admin</h2>

            <div class="stack-form">
                @if ($company->verification_status !== \App\Models\Company::VERIFICATION_VERIFIED)
                    <form method="POST" action="{{ route('admin.companies.verify', $company->id) }}">
                        @csrf
                        <input type="hidden" name="decision" value="verified">
                        <button type="submit" class="btn btn-green">Setujui &amp; Verifikasi Perusahaan</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('admin.companies.verify', $company->id) }}" class="stack-form">
                    @csrf
                    <input type="hidden" name="decision" value="revision">
                    <div class="field">
                        <label for="revision_reason">Minta Perbaikan Data (Perusahaan dapat mengajukan ulang)</label>
                        <input id="revision_reason" type="text" name="rejection_reason" placeholder="Contoh: Mohon unggah PDF NIB yang lebih jelas..." required>
                    </div>
                    <button type="submit" class="btn btn-secondary btn-sm">Minta Perbaikan</button>
                </form>

                <form
                    method="POST"
                    action="{{ route('admin.companies.verify', $company->id) }}"
                    class="stack-form"
                    onsubmit="return confirm('Yakin ingin menolak verifikasi perusahaan ini?');"
                >
                    @csrf
                    <input type="hidden" name="decision" value="rejected">
                    <div class="field">
                        <label for="reject_reason">Tolak Verifikasi (Wajib isi alasan)</label>
                        <input id="reject_reason" type="text" name="rejection_reason" placeholder="Alasan penolakan verifikasi..." required>
                    </div>
                    <button type="submit" class="btn btn-danger btn-sm">Tolak Perusahaan</button>
                </form>

                @if ($company->verification_status === \App\Models\Company::VERIFICATION_VERIFIED)
                    <form
                        method="POST"
                        action="{{ route('admin.companies.verify', $company->id) }}"
                        class="stack-form"
                        onsubmit="return confirm('Yakin ingin mencabut verifikasi? Seluruh lowongan perusahaan ini akan langsung disembunyikan dari publik.');"
                    >
                        @csrf
                        <input type="hidden" name="decision" value="revoked">
                        <div class="field">
                            <label for="revoke_reason">Cabut Verifikasi (Otomatis menyembunyikan lowongan publik)</label>
                            <input id="revoke_reason" type="text" name="rejection_reason" placeholder="Alasan pencabutan verifikasi..." required>
                        </div>
                        <button type="submit" class="btn btn-danger btn-sm">Cabut Verifikasi</button>
                    </form>
                @endif
            </div>
        </section>

        <section class="card">
            <h2 class="section-heading" style="margin-bottom: 6px;">Catatan Internal Admin</h2>
            <p class="apply-text" style="margin-top: 0;">Catatan ini hanya terlihat oleh admin dan tidak pernah ditampilkan ke perusahaan maupun publik.</p>

            <form method="POST" action="{{ route('admin.companies.internalNotes', $company->id) }}" class="stack-form">
                @csrf
                @method('PUT')
                <div class="field">
                    <label for="admin_internal_notes">Isi Catatan Internal</label>
                    <textarea id="admin_internal_notes" name="admin_internal_notes" rows="5" placeholder="Tulis hasil pengecekan OSS, kontak PIC, atau catatan audit...">{{ old('admin_internal_notes', $company->admin_internal_notes) }}</textarea>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Catatan Internal</button>
                </div>
            </form>
        </section>
    </div>

    <div class="settings-grid">
        <section class="card">
            <div class="results-bar" style="margin-bottom: 12px;">
                <h2 class="section-heading">Daftar Lowongan Perusahaan</h2>
                <span class="results-count">{{ $company->jobs->count() }} lowongan</span>
            </div>

            @if ($company->jobs->isEmpty())
                <p class="apply-text" style="margin-bottom: 0;">Perusahaan belum membuat lowongan apa pun.</p>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Status</th>
                                <th>Pelamar</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($company->jobs as $job)
                                <tr>
                                    <td>
                                        <strong>{{ $job->judul }}</strong>
                                        <div style="font-size: 0.82rem; color: var(--plum-muted);">{{ $job->lokasi }} &middot; {{ $job->deadline->format('d M Y') }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $job->status === 'buka' ? 'badge-open' : 'badge-closed' }}">{{ ucfirst($job->status) }}</span>
                                        @if ($job->is_hidden)
                                            <span class="badge badge-rejected">Disembunyikan</span>
                                        @endif
                                    </td>
                                    <td>{{ $job->applications_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <h2 class="section-heading" style="margin-bottom: 12px;">Timeline Riwayat Verifikasi</h2>

            @if ($company->verificationEvents->isEmpty())
                <p class="apply-text" style="margin-bottom: 0;">Belum ada catatan riwayat verifikasi.</p>
            @else
                <ul class="timeline-list">
                    @foreach ($company->verificationEvents as $event)
                        <li class="timeline-item">
                            <div style="display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                                <strong>{{ $event->actionLabel() }}</strong>
                                <span style="font-size: 0.82rem; color: var(--plum-muted);">{{ $event->created_at?->format('d M Y H:i') }}</span>
                            </div>
                            @if ($event->admin)
                                <div style="font-size: 0.82rem; color: var(--plum-muted);">Oleh: {{ $event->admin->name }}</div>
                            @endif
                            @if ($event->notes)
                                <div style="font-size: 0.88rem; margin-top: 4px;">{{ $event->notes }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
