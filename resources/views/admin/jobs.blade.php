@extends('layouts.admin')

@section('title', 'Moderasi Lowongan - Admin KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Moderasi Konten</span>
            <h1 style="margin: 0;">Moderasi Lowongan</h1>
        </div>
    </div>

    <section class="card">
        <div class="results-bar">
            <h2 class="section-heading">Total: {{ $jobs->total() }} lowongan</h2>
            <form method="GET" action="{{ route('admin.jobs.index') }}" class="inline-form" style="display: flex; gap: 8px; flex-wrap: wrap;">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul, lokasi, perusahaan..." class="pill-input">
                <select name="status" class="pill-input">
                    <option value="">Semua Status</option>
                    <option value="buka" {{ $status === 'buka' ? 'selected' : '' }}>Buka</option>
                    <option value="tutup" {{ $status === 'tutup' ? 'selected' : '' }}>Tutup</option>
                </select>
                <select name="visibility" class="pill-input">
                    <option value="">Semua Visibilitas</option>
                    <option value="visible" {{ $visibility === 'visible' ? 'selected' : '' }}>Tampil</option>
                    <option value="hidden" {{ $visibility === 'hidden' ? 'selected' : '' }}>Disembunyikan</option>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            </form>
        </div>

        @if ($jobs->isEmpty())
            <div class="empty-state" style="padding: 32px;">
                <h3>Tidak ada lowongan ditemukan</h3>
                <p style="margin-bottom: 0;">Coba ubah filter status atau kata kunci pencarian.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Lowongan</th>
                            <th>Perusahaan</th>
                            <th>Status &amp; Visibilitas</th>
                            <th>Pelamar</th>
                            <th>Moderasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jobs as $job)
                            <tr>
                                <td>
                                    <strong>{{ $job->judul }}</strong>
                                    <div style="font-size: 0.84rem; color: var(--plum-muted);">{{ $job->lokasi }} &middot; {{ $job->deadline->format('d M Y') }}</div>
                                    @if ($job->moderation_reason)
                                        <div style="font-size: 0.8rem; color: var(--rose-dark);">Catatan: {{ $job->moderation_reason }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($job->company)
                                        <a href="{{ route('admin.companies.show', $job->company->id) }}">{{ $job->company->nama }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $job->status === 'buka' ? 'badge-open' : 'badge-closed' }}">
                                        {{ $job->status === 'buka' ? 'Buka' : 'Tutup' }}
                                    </span>
                                    @if ($job->is_hidden)
                                        <span class="badge badge-rejected">Disembunyikan</span>
                                    @endif
                                </td>
                                <td>{{ $job->applications_count }}</td>
                                <td>
                                    <div class="table-actions">
                                        <form method="POST" action="{{ route('admin.jobs.moderate', $job->id) }}" class="inline-form" style="display: flex; gap: 4px; flex-wrap: wrap;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="{{ $job->is_hidden ? 'unhide' : 'hide' }}">
                                            <input type="text" name="moderation_reason" placeholder="Alasan (opsional)" class="pill-input" style="max-width: 140px; padding: 4px 10px;">
                                            <button type="submit" class="btn btn-secondary btn-sm">
                                                {{ $job->is_hidden ? 'Pulihkan' : 'Sembunyikan' }}
                                            </button>
                                        </form>

                                        @if ($job->status !== 'tutup')
                                            <form method="POST" action="{{ route('admin.jobs.moderate', $job->id) }}" class="inline-form">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="action" value="force_close">
                                                <button type="submit" class="btn btn-danger btn-sm">Tutup Paksa</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pagination-wrap">
                {{ $jobs->links() }}
            </div>
        @endif
    </section>
@endsection
