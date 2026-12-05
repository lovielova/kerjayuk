@extends('layouts.admin')

@section('title', 'Antrean Verifikasi Perusahaan - Admin KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Verifikasi Legalitas</span>
            <h1 style="margin: 0;">Verifikasi Perusahaan</h1>
        </div>
    </div>

    <div class="admin-tabs" role="tablist" aria-label="Filter status verifikasi">
        <a href="{{ route('admin.verifications', ['status' => 'pending', 'q' => $search]) }}" class="admin-tab {{ $status === 'pending' ? 'is-active' : '' }}">
            Menunggu ({{ $counts['pending'] }})
        </a>
        <a href="{{ route('admin.verifications', ['status' => 'revision', 'q' => $search]) }}" class="admin-tab {{ $status === 'revision' ? 'is-active' : '' }}">
            Perlu Perbaikan ({{ $counts['revision'] }})
        </a>
        <a href="{{ route('admin.verifications', ['status' => 'verified', 'q' => $search]) }}" class="admin-tab {{ $status === 'verified' ? 'is-active' : '' }}">
            Terverifikasi ({{ $counts['verified'] }})
        </a>
        <a href="{{ route('admin.verifications', ['status' => 'rejected', 'q' => $search]) }}" class="admin-tab {{ $status === 'rejected' ? 'is-active' : '' }}">
            Ditolak ({{ $counts['rejected'] }})
        </a>
        <a href="{{ route('admin.verifications', ['status' => 'all', 'q' => $search]) }}" class="admin-tab {{ $status === 'all' ? 'is-active' : '' }}">
            Semua ({{ $counts['all'] }})
        </a>
    </div>

    <section class="card">
        <div class="results-bar">
            <h2 class="section-heading">Daftar Permohonan ({{ $companies->total() }})</h2>
            <form method="GET" action="{{ route('admin.verifications') }}" class="inline-form" style="display: flex; gap: 8px; flex-wrap: wrap;">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIB, lokasi, email..." class="pill-input">
                <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
            </form>
        </div>

        @if ($companies->isEmpty())
            <div class="empty-state" style="padding: 32px;">
                <h3>Tidak ada perusahaan di kategori ini</h3>
                <p style="margin-bottom: 0;">Coba pindah ke tab status lain atau bersihkan kata kunci pencarian.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Perusahaan &amp; NIB</th>
                            <th>PIC &amp; Kontak</th>
                            <th>Dokumen</th>
                            <th>Status &amp; Durasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($companies as $company)
                            @php
                                $isPendingLike = in_array($company->verification_status, [\App\Models\Company::VERIFICATION_PENDING, \App\Models\Company::VERIFICATION_REVISION], true);
                                $isOver2Days = $isPendingLike && $company->created_at && $company->created_at->lte(now()->subDays(2));
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $company->nama }}</strong>
                                    <div style="font-size: 0.84rem; color: var(--plum-muted);">
                                        NIB: {{ $company->nib ?: '-' }} &middot; {{ $company->lokasi }}
                                    </div>
                                </td>
                                <td>
                                    <div>{{ $company->pic_nama ?: $company->user?->name }}</div>
                                    <div style="font-size: 0.84rem; color: var(--plum-muted);">{{ $company->user?->email }}</div>
                                </td>
                                <td>
                                    @if ($company->latestDocument)
                                        <span class="badge badge-intern">PDF Ada</span>
                                    @else
                                        <span class="badge badge-closed">Belum Ada</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($company->verification_status === \App\Models\Company::VERIFICATION_VERIFIED)
                                        <span class="badge badge-verified">Terverifikasi</span>
                                    @elseif ($company->verification_status === \App\Models\Company::VERIFICATION_REJECTED)
                                        <span class="badge badge-rejected">Ditolak</span>
                                    @elseif ($company->verification_status === \App\Models\Company::VERIFICATION_REVISION)
                                        <span class="badge badge-revision">Perlu Perbaikan</span>
                                    @else
                                        <span class="badge badge-pending">Pending</span>
                                    @endif

                                    @if ($isOver2Days)
                                        <span class="badge badge-rejected" style="margin-left: 4px;">&gt; 2 hari</span>
                                    @endif

                                    <div style="font-size: 0.8rem; color: var(--plum-muted); margin-top: 4px;">
                                        Masuk {{ $company->created_at?->format('d M Y') }}
                                    </div>
                                </td>
                                <td>
                                    <a href="{{ route('admin.companies.show', $company->id) }}" class="btn btn-primary btn-sm">Tinjau Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pagination-wrap">
                {{ $companies->links() }}
            </div>
        @endif
    </section>
@endsection
