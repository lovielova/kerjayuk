@extends('layouts.app')

@section('title', ($job ? 'Ubah Lowongan' : 'Buat Lowongan') . ' - KerjaYuk')

@section('content')
    <div class="back-row">
        <a href="{{ route('company.dashboard') }}" class="back-link">&larr; Kembali ke Dashboard</a>
    </div>

    <div class="auth-wrap" style="max-width: 720px;">
        <section class="card auth-card">
            <div class="auth-header">
                <span class="hero-badge">&#9733; Kelola Lowongan</span>
                <h1>{{ $job ? 'Ubah Lowongan' : 'Buat Lowongan Baru' }}</h1>
                <p>Lengkapi detail lowongan magang atau kerja paruh waktu untuk mahasiswa.</p>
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

            <form
                method="POST"
                action="{{ $job ? route('company.jobs.update', $job->id) : route('company.jobs.store') }}"
                class="stack-form"
            >
                @csrf
                @if ($job)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="judul">Judul Lowongan</label>
                    <input
                        id="judul"
                        type="text"
                        name="judul"
                        value="{{ old('judul', $job?->judul) }}"
                        placeholder="Contoh: Frontend Web Intern"
                        required
                    >
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="lokasi">Lokasi</label>
                        <input
                            id="lokasi"
                            type="text"
                            name="lokasi"
                            value="{{ old('lokasi', $job?->lokasi) }}"
                            placeholder="Contoh: Yogyakarta / Remote"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="tipe">Tipe</label>
                        <select id="tipe" name="tipe" required>
                            <option value="magang" @selected(old('tipe', $job?->tipe) === 'magang')>Magang</option>
                            <option value="paruh_waktu" @selected(old('tipe', $job?->tipe) === 'paruh_waktu')>Paruh Waktu</option>
                        </select>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="deadline">Deadline Pendaftaran</label>
                        <input
                            id="deadline"
                            type="datetime-local"
                            name="deadline"
                            value="{{ old('deadline', $job?->deadline?->format('Y-m-d\TH:i')) }}"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="status">Status Lowongan</label>
                        <select id="status" name="status" required>
                            <option value="buka" @selected(old('status', $job?->getRawOriginal('status') ?? 'buka') === 'buka')>Buka</option>
                            <option value="tutup" @selected(old('status', $job?->getRawOriginal('status')) === 'tutup')>Tutup</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="deskripsi">Deskripsi Pekerjaan</label>
                    <textarea id="deskripsi" name="deskripsi" required>{{ old('deskripsi', $job?->deskripsi) }}</textarea>
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">{{ $job ? 'Simpan Perubahan' : 'Terbitkan Lowongan' }}</button>
                    <a href="{{ route('company.dashboard') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </section>
    </div>
@endsection
