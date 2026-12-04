@extends('layouts.app')

@section('title', 'Daftar Akun - KerjaYuk')

@section('content')
    <div class="auth-wrap">
        <section class="card auth-card">
            <div class="auth-header">
                <span class="hero-badge">Mulai langkahmu &#9733;</span>
                <h1>Daftar di KerjaYuk</h1>
                <p>Pilih peran sesuai kebutuhanmu: cari peluang magang sebagai pelamar atau buka rekrutmen sebagai perusahaan.</p>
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

            <form method="POST" action="{{ route('register') }}" class="stack-form">
                @csrf

                <div class="field">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        id="nama"
                        type="text"
                        name="nama"
                        value="{{ old('nama') }}"
                        placeholder="Contoh: Nadia Putri"
                        required
                    >
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="nadia@mahasiswa.ac.id"
                        required
                    >
                </div>

                <div class="field">
                    <label for="role">Daftar Sebagai</label>
                    <select id="role" name="role" required>
                        <option value="pelamar" @selected(old('role', 'pelamar') === 'pelamar')>Pelamar (Mahasiswa / Fresh Graduate)</option>
                        <option value="perusahaan" @selected(old('role') === 'perusahaan')>Perusahaan (Rekruter)</option>
                    </select>
                </div>

                <div class="company-fields-box">
                    <p class="company-fields-title">Info Perusahaan (diisi jika mendaftar sebagai Perusahaan)</p>
                    <div class="stack-form">
                        <div class="field">
                            <label for="company_nama">Nama Perusahaan (opsional)</label>
                            <input
                                id="company_nama"
                                type="text"
                                name="company_nama"
                                value="{{ old('company_nama') }}"
                                placeholder="Contoh: Studio Kreatif Nusantara"
                            >
                        </div>

                        <div class="field">
                            <label for="lokasi">Lokasi Perusahaan (opsional)</label>
                            <input
                                id="lokasi"
                                type="text"
                                name="lokasi"
                                value="{{ old('lokasi') }}"
                                placeholder="Contoh: Bandung"
                            >
                        </div>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="password">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Minimal 6 karakter"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Konfirmasi Password</label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            placeholder="Ulangi password"
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Buat Akun</button>
            </form>

            <p class="auth-switch">
                Sudah punya akun?
                <a href="{{ route('login') }}">Masuk di sini</a>
            </p>
        </section>
    </div>
@endsection
