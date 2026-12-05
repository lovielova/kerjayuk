@extends('layouts.admin')

@section('title', 'Daftar Perusahaan - Admin KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Direktori Mitra</span>
            <h1 style="margin: 0;">Daftar Perusahaan</h1>
        </div>
        <a href="{{ route('admin.companies.export') }}" class="btn btn-green btn-sm">Ekspor CSV Perusahaan</a>
    </div>

    <section class="card">
        <div class="results-bar">
            <h2 class="section-heading">Total: {{ $companies->total() }} perusahaan</h2>
            <form method="GET" action="{{ route('admin.companies.index') }}" class="inline-form" style="display: flex; gap: 8px; flex-wrap: wrap;">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIB, kota, email..." class="pill-input">
                <select name="status" class="pill-input">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="revision" {{ $status === 'revision' ? 'selected' : '' }}>Perlu Perbaikan</option>
                    <option value="verified" {{ $status === 'verified' ? 'selected' : '' }}>Terverifikasi</option>
                    <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            </form>
        </div>

        @if ($companies->isEmpty())
            <div class="empty-state" style="padding: 32px;">
                <h3>Tidak ada perusahaan ditemukan</h3>
                <p style="margin-bottom: 0;">Coba ubah filter status atau kata kunci pencarian.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Perusahaan</th>
                            <th>NIB &amp; Industri</th>
                            <th>Lokasi</th>
                            <th>Lowongan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($companies as $company)
                            <tr>
                                <td>
                                    <strong>{{ $company->nama }}</strong>
                                    <div style="font-size: 0.84rem; color: var(--plum-muted);">{{ $company->user?->email }}</div>
                                </td>
                                <td>
                                    <div>{{ $company->nib ?: '-' }}</div>
                                    <div style="font-size: 0.84rem; color: var(--plum-muted);">{{ $company->industri ?: '-' }}</div>
                                </td>
                                <td>{{ $company->lokasi }}</td>
                                <td>{{ $company->jobs_count }}</td>
                                <td>
                                    <span class="badge {{ match($company->verification_status) {
                                        'verified' => 'badge-verified',
                                        'rejected' => 'badge-rejected',
                                        'revision' => 'badge-revision',
                                        default => 'badge-pending'
                                    } }}">{{ $company->verificationLabel() }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.companies.show', $company->id) }}" class="btn btn-outline btn-sm">Detail &amp; Tinjau</a>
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
