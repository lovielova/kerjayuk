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

            <form method="POST" action="{{ route('company.profile.update') }}" enctype="multipart/form-data" class="stack-form">
                @csrf
                @method('PUT')

                <div class="form-row-2">
                    <div class="field">
                        <label for="nama">Nama Perusahaan</label>
                        <input id="nama" type="text" name="nama" value="{{ old('nama', $company->nama) }}" required>
                    </div>

                    <div class="field">
                        <label for="nib">NIB (13 Digit)</label>
                        <input id="nib" type="text" name="nib" value="{{ old('nib', $company->nib) }}" maxlength="13" placeholder="1234567890123">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="lokasi">Kota / Lokasi</label>
                        <input id="lokasi" type="text" name="lokasi" value="{{ old('lokasi', $company->lokasi) }}" required>
                    </div>

                    <div class="field">
                        <label for="industri">Industri</label>
                        <input id="industri" type="text" name="industri" value="{{ old('industri', $company->industri) }}" placeholder="Contoh: Teknologi Informasi">
                    </div>
                </div>

                <div class="field">
                    <label for="alamat">Alamat Lengkap Kantor</label>
                    <input id="alamat" type="text" name="alamat" value="{{ old('alamat', $company->alamat) }}" placeholder="Jl. Sudirman Kav. 10">
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="website">Website (URL http/https)</label>
                        <input id="website" type="url" name="website" value="{{ old('website', $company->website) }}" placeholder="https://perusahaan.co.id">
                    </div>

                    <div class="field">
                        <label for="linkedin_url">LinkedIn / Media Sosial</label>
                        <input id="linkedin_url" type="url" name="linkedin_url" value="{{ old('linkedin_url', $company->linkedin_url) }}" placeholder="https://linkedin.com/company/...">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="pic_nama">Nama PIC</label>
                        <input id="pic_nama" type="text" name="pic_nama" value="{{ old('pic_nama', $company->pic_nama ?: $company->user?->name) }}">
                    </div>

                    <div class="field">
                        <label for="pic_jabatan">Jabatan PIC</label>
                        <input id="pic_jabatan" type="text" name="pic_jabatan" value="{{ old('pic_jabatan', $company->pic_jabatan) }}">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="pic_phone">Telepon PIC</label>
                        <input id="pic_phone" type="text" name="pic_phone" value="{{ old('pic_phone', $company->pic_phone) }}">
                    </div>

                    <div class="field">
                        <label for="ukuran">Ukuran Perusahaan</label>
                        <input id="ukuran" type="text" name="ukuran" value="{{ old('ukuran', $company->ukuran) }}" placeholder="Contoh: 11-50 karyawan">
                    </div>
                </div>

                <div class="field">
                    <label for="kontak">Kontak Rekrutmen</label>
                    <input id="kontak" type="text" name="kontak" value="{{ old('kontak', $company->kontak) }}" placeholder="Email HR / WhatsApp">
                </div>

                <div class="field">
                    <label for="deskripsi">Deskripsi Perusahaan</label>
                    <textarea id="deskripsi" name="deskripsi">{{ old('deskripsi', $company->deskripsi) }}</textarea>
                </div>

                <div class="field">
                    <label for="legal_document">Unggah Dokumen Legalitas Baru (PDF maks 2 MB, opsional)</label>
                    <input id="legal_document" type="file" name="legal_document" accept=".pdf,application/pdf">
                    @if ($company->documents->isNotEmpty())
                        <small style="color: var(--plum-muted);">
                            Dokumen terbaru:
                            <a href="{{ route('company.documents.download', $company->documents->first()->id) }}">
                                {{ $company->documents->first()->original_name }} ({{ $company->documents->first()->formattedSize() }})
                            </a>
                        </small>
                    @endif
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">Simpan Profil</button>
                    <a href="{{ route('company.dashboard') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </section>
    </div>
@endsection
