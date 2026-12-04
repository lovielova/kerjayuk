@extends('layouts.admin')

@section('title', 'Log Aktivitas Admin - KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Audit Trail</span>
            <h1 style="margin: 0;">Log Aktivitas Admin</h1>
        </div>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('admin.logs.index') }}" class="filter-form" style="margin-bottom: 16px;">
            <div class="field">
                <label for="admin_id">Admin</label>
                <select id="admin_id" name="admin_id">
                    <option value="">Semua Admin</option>
                    @foreach ($admins as $adm)
                        <option value="{{ $adm->id }}" {{ $filters['admin_id'] == (string) $adm->id ? 'selected' : '' }}>
                            {{ $adm->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="action">Aksi</label>
                <select id="action" name="action">
                    <option value="">Semua Aksi</option>
                    @foreach ($distinctActions as $act)
                        <option value="{{ $act }}" {{ $filters['action'] === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="date_from">Dari Tanggal</label>
                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}">
            </div>
            <div class="field">
                <label for="date_to">Sampai Tanggal</label>
                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}">
            </div>
            <div class="actions">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('admin.logs.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>

        @if ($logs->isEmpty())
            <div class="empty-state" style="padding: 32px;">
                <h3>Tidak ada log aktivitas</h3>
                <p style="margin-bottom: 0;">Coba ubah rentang tanggal atau filter aksi.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Admin</th>
                            <th>Aksi</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('d M Y H:i') }}</td>
                                <td>{{ $log->admin?->name ?? '-' }}</td>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->details }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pagination-wrap">
                {{ $logs->links() }}
            </div>
        @endif
    </section>
@endsection
