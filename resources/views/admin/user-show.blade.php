@extends('layouts.admin')

@section('title', 'Detail Pengguna: ' . $targetUser->name . ' - Admin KerjaYuk')

@section('content')
    <div class="back-row">
        <a href="{{ route('admin.users.index') }}" class="back-link">&larr; Kembali ke Daftar Pengguna</a>
    </div>

    <section class="card" style="margin-bottom: 20px;">
        <div class="job-header" style="margin-bottom: 14px;">
            <div>
                <h1 style="margin: 0 0 4px;">{{ $targetUser->name }}</h1>
                <p class="company-name" style="margin: 0;">
                    {{ $targetUser->email }} &middot;
                    <span class="role-chip">{{ strtoupper($targetUser->role) }}</span> &middot;
                    <span class="badge {{ $targetUser->is_active ? 'badge-open' : 'badge-closed' }}">
                        {{ $targetUser->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </p>
            </div>
        </div>

        <div class="detail-meta-strip" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));">
            <div class="detail-meta-box">
                <span class="meta-label">Terdaftar Pada</span>
                <span class="meta-value">{{ $targetUser->created_at?->format('d M Y H:i') }}</span>
            </div>
            @if ($targetUser->role === 'pelamar')
                <div class="detail-meta-box">
                    <span class="meta-label">Kampus</span>
                    <span class="meta-value">{{ $targetUser->kampus ?: '-' }}</span>
                </div>
                <div class="detail-meta-box">
                    <span class="meta-label">Jurusan</span>
                    <span class="meta-value">{{ $targetUser->jurusan ?: '-' }}</span>
                </div>
                <div class="detail-meta-box">
                    <span class="meta-label">Total Lamaran</span>
                    <span class="meta-value">{{ $targetUser->applications->count() }}</span>
                </div>
            @elseif ($targetUser->role === 'perusahaan' && $targetUser->company)
                <div class="detail-meta-box">
                    <span class="meta-label">Perusahaan</span>
                    <span class="meta-value">
                        <a href="{{ route('admin.companies.show', $targetUser->company->id) }}">{{ $targetUser->company->nama }}</a>
                    </span>
                </div>
                <div class="detail-meta-box">
                    <span class="meta-label">Status Verifikasi</span>
                    <span class="meta-value">{{ $targetUser->company->verificationLabel() }}</span>
                </div>
            @endif
        </div>
    </section>

    <section class="card">
        <h2 class="section-heading" style="margin-bottom: 10px;">Kelola Status Akun</h2>
        @if ($targetUser->id === auth()->id())
            <p class="apply-text" style="margin-bottom: 0;">Anda tidak dapat menonaktifkan akun administrator yang sedang aktif digunakan.</p>
        @else
            <form method="POST" action="{{ route('admin.users.toggleActive', $targetUser->id) }}" class="stack-form">
                @csrf
                @method('PATCH')
                <div class="field">
                    <label for="reason">Alasan / Catatan Perubahan Status (opsional)</label>
                    <input id="reason" type="text" name="reason" placeholder="Contoh: Pelanggaran ketentuan penggunaan platform">
                </div>
                <div>
                    <button type="submit" class="btn {{ $targetUser->is_active ? 'btn-danger' : 'btn-green' }}">
                        {{ $targetUser->is_active ? 'Nonaktifkan Akun Ini' : 'Aktifkan Kembali Akun Ini' }}
                    </button>
                </div>
            </form>
        @endif
    </section>
@endsection
