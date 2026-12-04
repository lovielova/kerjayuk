@extends('layouts.app')

@section('title', 'Edit Profil Perusahaan - KerjaYuk')

@section('content')
    <div class="back-row">
        <a href="{{ route('company.dashboard') }}" class="back-link">&larr; Kembali ke Dashboard</a>
    </div>

    <div class="auth-wrap" style="max-width: 720px;">
        <section class="card auth-card">
            <div class="auth-header">
                <span class="hero-badge">&#10022; Profil Perusahaan</span>
                <h1>Perbarui Profil Perusahaan</h1>
                <p>Informasi ini tampil di halaman publik profil perusahaan dan detail lowongan.</p>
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

            <form method="POST" action="{{ route('company.profile.update') }}" class="stack-form">
                @csrf
                @method('PUT')

                <div class="form-row-2">
                    <div class="field">
                        <label for="nama">Nama Perusahaan</label>
                        <input id="nama" type="text" name="nama" value="{{ old('nama', $company->nama) }}" required>
                    </div>

                    <div class="field">
                        <label for="lokasi">Lokasi</label>
                        <input id="lokasi" type="text" name="lokasi" value="{{ old('lokasi', $company->lokasi) }}" required>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="industri">Industri</label>
                        <input id="industri" type="text" name="industri" value="{{ old('industri', $company->industri) }}" placeholder="Contoh: Teknologi Informasi">
                    </div>

                    <div class="field">
                        <label for="ukuran">Ukuran Perusahaan</label>
                        <input id="ukuran" type="text" name="ukuran" value="{{ old('ukuran', $company->ukuran) }}" placeholder="Contoh: 11-50 karyawan">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="website">Website (URL)</label>
                        <input id="website" type="url" name="website" value="{{ old('website', $company->website) }}" placeholder="https://perusahaan.co.id">
                    </div>

                    <div class="field">
                        <label for="kontak">Kontak Rekrutmen</label>
                        <input id="kontak" type="text" name="kontak" value="{{ old('kontak', $company->kontak) }}" placeholder="Email HR / WhatsApp">
                    </div>
                </div>

                <div class="field">
                    <label for="deskripsi">Deskripsi Perusahaan</label>
                    <textarea id="deskripsi" name="deskripsi">{{ old('deskripsi', $company->deskripsi) }}</textarea>
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">Simpan Profil</button>
                    <a href="{{ route('company.dashboard') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </section>
    </div>
@endsection
