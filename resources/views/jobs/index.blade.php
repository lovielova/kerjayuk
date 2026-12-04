@extends('layouts.app')

@section('title', 'KerjaYuk - Daftar Lowongan')

@section('content')
    <section class="card">
        <form method="GET" action="{{ route('jobs.index') }}" class="filter-form">
            <div class="field">
                <label for="q">Kata Kunci</label>
                <input
                    id="q"
                    type="text"
                    name="q"
                    value="{{ $filters['q'] ?? '' }}"
                    placeholder="Contoh: Backend, Desain..."
                >
            </div>

            <div class="field">
                <label for="lokasi">Lokasi</label>
                <input
                    id="lokasi"
                    type="text"
                    name="lokasi"
                    value="{{ $filters['lokasi'] ?? '' }}"
                    placeholder="Contoh: Jakarta, Bandung..."
                >
            </div>

            <div class="field">
                <label for="tipe">Tipe Pekerjaan</label>
                <select id="tipe" name="tipe">
                    <option value="">Semua Tipe</option>
                    <option value="magang" @selected(($filters['tipe'] ?? '') === 'magang')>Magang</option>
                    <option value="paruh_waktu" @selected(($filters['tipe'] ?? '') === 'paruh_waktu')>Paruh Waktu</option>
                </select>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('jobs.index') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </section>

    @forelse ($jobs as $job)
        <article class="card">
            <div class="job-header">
                <div>
                    <h2 class="job-title">
                        <a href="{{ route('jobs.show', $job->id) }}">{{ $job->judul }}</a>
                    </h2>
                    <div>{{ $job->company?->nama ?? 'Perusahaan' }}</div>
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

            <p class="description">{{ \Illuminate\Support\Str::limit($job->deskripsi, 180) }}</p>

            <a href="{{ route('jobs.show', $job->id) }}" class="btn btn-secondary">Lihat Detail</a>
        </article>
    @empty
        <div class="card empty-state">
            <p>Belum ada lowongan yang sesuai dengan filter saat ini.</p>
        </div>
    @endforelse
@endsection
