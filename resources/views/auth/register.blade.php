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
                        <p class="company-fields-title">Profil Perusahaan</p>
                        <div class="stack-form">
                            <div class="field">
                                <label for="company_nama">Nama Perusahaan</label>
                                <input
                                    id="company_nama"
                                    type="text"
                                    name="company_nama"
                                    value="{{ old('company_nama') }}"
                                    placeholder="Contoh: Studio Kreatif Nusantara"
                                    {{ $activeRole === 'perusahaan' ? 'required' : '' }}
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
            var companyNameInput = document.getElementById('company_nama');
            var namaLabel = document.querySelector('[data-nama-label]');
            var banner = document.querySelector('[data-role-banner]');
            var submitBtn = document.querySelector('[data-submit-btn]');
            if (!chooser || !form || !roleInput) return;

            chooser.querySelectorAll('[data-role-option]').forEach(function (card) {
                card.addEventListener('click', function (e) {
                    e.preventDefault();
                    var role = card.getAttribute('data-role-option');
                    chooser.querySelectorAll('[data-role-option]').forEach(function (c) {
                        c.classList.toggle('is-active', c === card);
                    });
                    roleInput.value = role;
                    form.classList.remove('is-hidden');
                    if (companyFields) {
                        companyFields.classList.toggle('is-hidden', role !== 'perusahaan');
                    }
                    if (companyNameInput) {
                        companyNameInput.required = (role === 'perusahaan');
                    }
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
