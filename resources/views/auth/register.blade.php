@extends('layouts.app')

@section('title', 'Daftar Akun - KerjaYuk')

@section('content')
    @php
        $activeRole = in_array($selectedRole ?? old('role'), ['pelamar', 'perusahaan'], true)
            ? ($selectedRole ?? old('role'))
            : null;
    @endphp

    <div class="auth-wrap" style="max-width: 660px;">
        <section class="card auth-card">
            <div class="auth-header">
                <span class="hero-badge">Mulai langkahmu &#9733;</span>
                <h1>Daftar di KerjaYuk</h1>
                <p>Pilih dulu peranmu sebelum mengisi formulir pendaftaran.</p>
            </div>

            <div class="role-chooser-grid" data-role-chooser data-mode="register">
                <a
                    href="{{ route('register', ['role' => 'pelamar']) }}"
                    class="role-card role-card-pelamar {{ $activeRole === 'pelamar' ? 'is-active' : '' }}"
                    data-role-option="pelamar"
                >
                    <span class="role-card-badge">Mahasiswa</span>
                    <strong>Aku Pelamar</strong>
                    <span>Buat akun pelamar &amp; lamar lowongan dengan CV PDF.</span>
                </a>

                <a
                    href="{{ route('register', ['role' => 'perusahaan']) }}"
                    class="role-card role-card-perusahaan {{ $activeRole === 'perusahaan' ? 'is-active' : '' }}"
                    data-role-option="perusahaan"
                >
                    <span class="role-card-badge">Rekruter</span>
                    <strong>Aku Perusahaan</strong>
                    <span>Buat akun perusahaan &amp; mulai rekrut talenta muda.</span>
                </a>
            </div>

            <p class="auth-note-small">Akun admin dibuat oleh sistem dan tidak tersedia untuk pendaftaran publik.</p>

            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <ul class="error-list">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="role-form-panel" data-role-panel>
                <div class="selected-role-banner" data-role-banner>
                    @if ($activeRole === 'perusahaan')
                        Mendaftar sebagai <strong>Perusahaan</strong>
                    @elseif ($activeRole === 'pelamar')
                        Mendaftar sebagai <strong>Pelamar</strong>
                    @else
                        Pilih kartu <strong>Aku Pelamar</strong> atau <strong>Aku Perusahaan</strong> di atas untuk membuka formulir.
                    @endif
                </div>

                <form
                    method="POST"
                    action="{{ route('register') }}"
                    enctype="multipart/form-data"
                    class="stack-form {{ $activeRole ? '' : 'is-hidden' }}"
                    data-auth-form
                >
                    @csrf
                    <input type="hidden" name="role" value="{{ $activeRole ?? 'pelamar' }}" data-role-input>

                    <div class="field">
                        <label for="nama" data-nama-label>
                            {{ $activeRole === 'perusahaan' ? 'Nama PIC' : 'Nama Lengkap' }}
                        </label>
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

                    <div class="company-fields-box {{ $activeRole === 'perusahaan' ? '' : 'is-hidden' }}" data-company-fields>
                        <p class="company-fields-title">Data Verifikasi &amp; Legalitas Perusahaan</p>
                        <div class="stack-form">
                            <div class="form-row-2">
                                <div class="field">
                                    <label for="company_nama">Nama Perusahaan *</label>
                                    <input
                                        id="company_nama"
                                        type="text"
                                        name="company_nama"
                                        value="{{ old('company_nama') }}"
                                        placeholder="Contoh: PT Studio Kreatif Nusantara"
                                        data-company-required
                                        {{ $activeRole === 'perusahaan' ? 'required' : 'disabled' }}
                                    >
                                </div>

                                <div class="field">
                                    <label for="nib">NIB (13 Digit Angka) *</label>
                                    <input
                                        id="nib"
                                        type="text"
                                        name="nib"
                                        value="{{ old('nib') }}"
                                        inputmode="numeric"
                                        maxlength="13"
                                        placeholder="1234567890123"
                                        data-company-required
                                        {{ $activeRole === 'perusahaan' ? 'required' : 'disabled' }}
                                    >
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="field">
                                    <label for="industri">Industri *</label>
                                    <input
                                        id="industri"
                                        type="text"
                                        name="industri"
                                        value="{{ old('industri') }}"
                                        placeholder="Contoh: Teknologi Informasi"
                                        data-company-required
                                        {{ $activeRole === 'perusahaan' ? 'required' : 'disabled' }}
                                    >
                                </div>

                                <div class="field">
                                    <label for="lokasi">Kota / Lokasi *</label>
                                    <input
                                        id="lokasi"
                                        type="text"
                                        name="lokasi"
                                        value="{{ old('lokasi') }}"
                                        placeholder="Contoh: Bandung"
                                        data-company-required
                                        {{ $activeRole === 'perusahaan' ? 'required' : 'disabled' }}
                                    >
                                </div>
                            </div>

                            <div class="field">
                                <label for="alamat">Alamat Lengkap Kantor *</label>
                                <textarea
                                    id="alamat"
                                    name="alamat"
                                    rows="2"
                                    placeholder="Jl. Merdeka No. 10, Bandung"
                                    data-company-required
                                    {{ $activeRole === 'perusahaan' ? 'required' : 'disabled' }}
                                >{{ old('alamat') }}</textarea>
                            </div>

                            <div class="form-row-2">
                                <div class="field">
                                    <label for="website">Website Resmi (http/https) *</label>
                                    <input
                                        id="website"
                                        type="url"
                                        name="website"
                                        value="{{ old('website') }}"
                                        placeholder="https://perusahaan.co.id"
                                        data-company-required
                                        {{ $activeRole === 'perusahaan' ? 'required' : 'disabled' }}
                                    >
                                </div>

                                <div class="field">
                                    <label for="linkedin_url">LinkedIn / Media Sosial (opsional)</label>
                                    <input
                                        id="linkedin_url"
                                        type="url"
                                        name="linkedin_url"
                                        value="{{ old('linkedin_url') }}"
                                        placeholder="https://linkedin.com/company/..."
                                        data-company-optional
                                        {{ $activeRole === 'perusahaan' ? '' : 'disabled' }}
                                    >
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="field">
                                    <label for="pic_jabatan">Jabatan PIC *</label>
                                    <input
                                        id="pic_jabatan"
                                        type="text"
                                        name="pic_jabatan"
                                        value="{{ old('pic_jabatan') }}"
                                        placeholder="Contoh: HR Manager / Founder"
                                        data-company-required
                                        {{ $activeRole === 'perusahaan' ? 'required' : 'disabled' }}
                                    >
                                </div>

                                <div class="field">
                                    <label for="pic_phone">Nomor Telepon PIC *</label>
                                    <input
                                        id="pic_phone"
                                        type="text"
                                        name="pic_phone"
                                        value="{{ old('pic_phone') }}"
                                        placeholder="081234567890"
                                        data-company-required
                                        {{ $activeRole === 'perusahaan' ? 'required' : 'disabled' }}
                                    >
                                </div>
                            </div>

                            <div class="field">
                                <label for="deskripsi">Deskripsi Singkat Perusahaan (opsional)</label>
                                <textarea
                                    id="deskripsi"
                                    name="deskripsi"
                                    rows="2"
                                    placeholder="Ceritakan bidang usaha dan program magang perusahaan..."
                                    data-company-optional
                                    {{ $activeRole === 'perusahaan' ? '' : 'disabled' }}
                                >{{ old('deskripsi') }}</textarea>
                            </div>

                            <div class="field">
                                <label for="legal_document">Dokumen Legalitas (NIB / Akta / Surat Tugas, PDF maks 2 MB) *</label>
                                <input
                                    id="legal_document"
                                    type="file"
                                    name="legal_document"
                                    accept=".pdf,application/pdf"
                                    data-company-required
                                    {{ $activeRole === 'perusahaan' ? 'required' : 'disabled' }}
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

                    <button type="submit" class="btn btn-primary btn-block" data-submit-btn>
                        {{ $activeRole === 'perusahaan' ? 'Daftar sebagai Perusahaan' : 'Daftar sebagai Pelamar' }}
                    </button>
                </form>
            </div>

            <p class="auth-switch">
                Sudah punya akun?
                <a href="{{ route('login') }}">Masuk di sini</a>
            </p>
        </section>
    </div>

    <script>
        (function () {
            var chooser = document.querySelector('[data-role-chooser]');
            var form = document.querySelector('[data-auth-form]');
            var roleInput = document.querySelector('[data-role-input]');
            var companyFields = document.querySelector('[data-company-fields]');
            var companyRequiredInputs = document.querySelectorAll('[data-company-required]');
            var companyOptionalInputs = document.querySelectorAll('[data-company-optional]');
            var namaLabel = document.querySelector('[data-nama-label]');
            var banner = document.querySelector('[data-role-banner]');
            var submitBtn = document.querySelector('[data-submit-btn]');
            if (!chooser || !form || !roleInput) return;

            function syncCompanyFieldState(isCompany) {
                if (companyFields) {
                    companyFields.classList.toggle('is-hidden', !isCompany);
                }
                companyRequiredInputs.forEach(function (el) {
                    el.disabled = !isCompany;
                    el.required = isCompany;
                });
                companyOptionalInputs.forEach(function (el) {
                    el.disabled = !isCompany;
                });
            }

            syncCompanyFieldState(roleInput.value === 'perusahaan');

            chooser.querySelectorAll('[data-role-option]').forEach(function (card) {
                card.addEventListener('click', function (e) {
                    e.preventDefault();
                    var role = card.getAttribute('data-role-option');
                    chooser.querySelectorAll('[data-role-option]').forEach(function (c) {
                        c.classList.toggle('is-active', c === card);
                    });
                    roleInput.value = role;
                    form.classList.remove('is-hidden');
                    syncCompanyFieldState(role === 'perusahaan');
                    if (namaLabel) {
                        namaLabel.textContent = role === 'perusahaan' ? 'Nama PIC' : 'Nama Lengkap';
                    }
                    if (banner) {
                        banner.innerHTML = role === 'perusahaan'
                            ? 'Mendaftar sebagai <strong>Perusahaan</strong>'
                            : 'Mendaftar sebagai <strong>Pelamar</strong>';
                    }
                    if (submitBtn) {
                        submitBtn.textContent = role === 'perusahaan'
                            ? 'Daftar sebagai Perusahaan'
                            : 'Daftar sebagai Pelamar';
                    }
                });
            });
        })();
    </script>
@endsection
