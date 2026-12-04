@extends('layouts.app')

@section('title', $job->judul . ' - KerjaYuk')

@section('content')
    <div style="margin-bottom: 16px;">
        <a href="{{ route('jobs.index') }}" class="btn btn-secondary">&larr; Kembali ke Daftar Lowongan</a>
    </div>

    <article class="card">
        <div class="job-header">
            <div>
                <h1 style="margin: 0 0 6px; font-size: 1.5rem;">{{ $job->judul }}</h1>
                <strong>{{ $job->company?->nama ?? 'Perusahaan' }}</strong>
            </div>
            <div class="badges">
                <span class="badge badge-type">
                    {{ $job->tipe === 'paruh_waktu' ? 'Paruh Waktu' : 'Magang' }}
                </span>
                <span class="badge {{ $job->status === 'buka' ? 'badge-open' : 'badge-closed' }}">
                    {{ $job->status === 'buka' ? 'Buka' : 'Tutup' }}
                </span>
            </div>
        </div>

        <div class="meta">
            <span>Lokasi: {{ $job->lokasi }}</span>
            <span>Deadline: {{ $job->deadline->format('d M Y H:i') }}</span>
        </div>

        <hr style="border: 0; border-top: 1px solid var(--border); margin: 16px 0;">

        <h2 style="font-size: 1.05rem; margin-top: 0;">Deskripsi Pekerjaan</h2>
        <p class="description">{{ $job->deskripsi }}</p>

        @if ($job->company)
            <hr style="border: 0; border-top: 1px solid var(--border); margin: 16px 0;">
            <h2 style="font-size: 1.05rem; margin-top: 0;">Tentang Perusahaan</h2>
            <p style="margin: 0 0 6px;"><strong>{{ $job->company->nama }}</strong> &mdash; {{ $job->company->lokasi }}</p>
            @if ($job->company->deskripsi)
                <p class="description">{{ $job->company->deskripsi }}</p>
            @endif
        @endif
    </article>
@endsection
