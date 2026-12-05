@extends('layouts.admin')

@section('title', 'Manajemen Pengguna - Admin KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Akun Platform</span>
            <h1 style="margin: 0;">Manajemen Pengguna</h1>
        </div>
        <a href="{{ route('admin.users.export') }}" class="btn btn-green btn-sm">Ekspor CSV Pengguna</a>
    </div>

    <section class="card">
        <div class="results-bar">
            <h2 class="section-heading">Total: {{ $users->total() }} pengguna</h2>
            <form method="GET" action="{{ route('admin.users.index') }}" class="inline-form" style="display: flex; gap: 8px; flex-wrap: wrap;">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau email..." class="pill-input">
                <select name="role" class="pill-input">
                    <option value="">Semua Role</option>
                    <option value="pelamar" {{ $role === 'pelamar' ? 'selected' : '' }}>Pelamar</option>
                    <option value="perusahaan" {{ $role === 'perusahaan' ? 'selected' : '' }}>Perusahaan</option>
                    <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Admin</option>
                </select>
                <select name="active" class="pill-input">
                    <option value="">Semua Status</option>
                    <option value="1" {{ $active === '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ $active === '0' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            </form>
        </div>

        @if ($users->isEmpty())
            <div class="empty-state" style="padding: 32px;">
                <h3>Pengguna tidak ditemukan</h3>
                <p style="margin-bottom: 0;">Tidak ada pengguna yang cocok dengan filter yang dipilih.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama &amp; Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Terdaftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $u)
                            <tr>
                                <td>
                                    <strong>{{ $u->name }}</strong>
                                    <div style="font-size: 0.84rem; color: var(--plum-muted);">{{ $u->email }}</div>
                                </td>
                                <td><span class="role-chip">{{ $u->role }}</span></td>
                                <td>
                                    <span class="badge {{ $u->is_active ? 'badge-open' : 'badge-closed' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>{{ $u->created_at?->format('d M Y') }}</td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.users.show', $u->id) }}" class="btn btn-outline btn-sm">Detail</a>
                                        @if ($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.toggleActive', $u->id) }}" class="inline-form">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm {{ $u->is_active ? 'btn-danger' : 'btn-green' }}">
                                                    {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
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
                {{ $users->links() }}
            </div>
        @endif
    </section>
@endsection
