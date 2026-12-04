@extends('layouts.admin')

@section('title', 'Laporan Lowongan - Admin KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Pelaporan Pelamar</span>
            <h1 style="margin: 0;">Laporan Lowongan</h1>
        </div>
    </div>

    <div class="admin-tabs" role="tablist" aria-label="Filter status laporan">
        <a href="{{ route('admin.reports.index', ['status' => 'all']) }}" class="admin-tab {{ $status === 'all' ? 'is-active' : '' }}">
            Semua ({{ $counts['all'] }})
        </a>
        <a href="{{ route('admin.reports.index', ['status' => 'baru']) }}" class="admin-tab {{ $status === 'baru' ? 'is-active' : '' }}">
            Baru ({{ $counts['baru'] }})
        </a>
        <a href="{{ route('admin.reports.index', ['status' => 'ditinjau']) }}" class="admin-tab {{ $status === 'ditinjau' ? 'is-active' : '' }}">
            Ditinjau ({{ $counts['ditinjau'] }})
        </a>
        <a href="{{ route('admin.reports.index', ['status' => 'selesai']) }}" class="admin-tab {{ $status === 'selesai' ? 'is-active' : '' }}">
            Selesai ({{ $counts['selesai'] }})
        </a>
    </div>

    <section class="card">
        @if ($reports->isEmpty())
            <div class="empty-state" style="padding: 36px;">
                <h3>Belum ada laporan di kategori ini</h3>
                <p style="margin-bottom: 0;">Laporan pelamar yang masuk akan muncul di sini untuk ditinjau dan ditindaklanjuti.</p>
            </div>
        @else
            <div class="stack-form">
                @foreach ($reports as $report)
                    <article class="timeline-item">
                        <div class="job-header" style="margin-bottom: 8px;">
                            <div>
                                <strong>{{ $report->job?->judul ?? 'Lowongan Dihapus' }}</strong>
                                @if ($report->job?->company)
                                    &middot;
                                    <a href="{{ route('admin.companies.show', $report->job->company->id) }}">
                                        {{ $report->job->company->nama }}
                                    </a>
                                @endif
                                <div style="font-size: 0.85rem; color: var(--plum-muted); margin-top: 2px;">
                                    Pelapor: <strong>{{ $report->reporter?->name ?? '-' }}</strong> ({{ $report->reporter?->email ?? '-' }}) &middot;
                                    {{ $report->created_at?->format('d M Y H:i') }}
                                </div>
                            </div>
                            <div class="table-actions">
                                <span class="badge {{ match($report->status) {
                                    'selesai' => 'badge-verified',
                                    'ditinjau' => 'badge-revision',
                                    default => 'badge-rejected'
                                } }}">{{ $report->statusLabel() }}</span>
                                @if ($report->job?->is_hidden)
                                    <span class="badge badge-closed">Lowongan Disembunyikan</span>
                                @elseif ($report->job?->status === 'tutup')
                                    <span class="badge badge-closed">Lowongan Tutup</span>
                                @endif
                            </div>
                        </div>

                        <p style="margin: 0 0 6px;">
                            <strong>Alasan:</strong> {{ $report->reasonLabel() }}
                        </p>
                        @if ($report->description)
                            <p class="description" style="margin: 0 0 8px;">{{ $report->description }}</p>
                        @endif
                        @if ($report->admin_notes)
                            <p style="margin: 0 0 8px; font-size: 0.86rem; color: var(--plum-muted);">
                                <strong>Catatan Admin:</strong> {{ $report->admin_notes }}
                                @if ($report->resolver)
                                    ({{ $report->resolver->name }})
                                @endif
                            </p>
                        @endif

                        @if ($report->status !== \App\Models\JobReport::STATUS_SELESAI)
                            <form method="POST" action="{{ route('admin.reports.resolve', $report->id) }}" class="stack-form" style="margin-top: 10px; padding-top: 10px; border-top: 1.5px dashed var(--border);">
                                @csrf
                                <div class="field">
                                    <label for="notes_{{ $report->id }}">Catatan Tindak Lanjut Admin (opsional)</label>
                                    <input id="notes_{{ $report->id }}" type="text" name="admin_notes" value="{{ $report->admin_notes }}" placeholder="Catatan moderasi atau alasan tindakan...">
                                </div>
                                <div class="table-actions">
                                    @if ($report->status === \App\Models\JobReport::STATUS_BARU)
                                        <button type="submit" name="action" value="review" class="btn btn-secondary btn-sm">Tandai Ditinjau</button>
                                    @endif
                                    <button type="submit" name="action" value="hide_job" class="btn btn-danger btn-sm">Sembunyikan Lowongan &amp; Selesaikan</button>
                                    <button type="submit" name="action" value="force_close_job" class="btn btn-danger btn-sm">Tutup Paksa &amp; Selesaikan</button>
                                    <button type="submit" name="action" value="resolve" class="btn btn-green btn-sm">Tandai Selesai (Tanpa Aksi)</button>
                                </div>
                            </form>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="pagination-wrap">
                {{ $reports->links() }}
            </div>
        @endif
    </section>
@endsection
