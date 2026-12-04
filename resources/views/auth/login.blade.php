@extends('layouts.app')

@section('title', 'Masuk - KerjaYuk')

@section('content')
    @php
        $activeRole = in_array($selectedRole ?? old('role'), ['pelamar', 'perusahaan', 'admin'], true)
            ? ($selectedRole ?? old('role'))
            : null;
    @endphp

    <div class="auth-wrap" style="max-width: 780px;">
        <section class="card auth-card">
            <div class="auth-header">
                <span class="hero-badge">Halo lagi! &#10022;</span>
                <h1>Masuk ke KerjaYuk</h1>
                <p>Pilih dulu peranmu sebelum masuk agar pengalamanmu langsung pas.</p>
            </div>

            <div class="role-chooser-grid role-chooser-grid-3" data-role-chooser data-mode="login">
                <a
                    href="{{ route('login', ['role' => 'pelamar']) }}"
                    class="role-card role-card-pelamar {{ $activeRole === 'pelamar' ? 'is-active' : '' }}"
                    data-role-option="pelamar"
                >
                    <span class="role-card-badge">Mahasiswa</span>
                    <strong>Aku Pelamar</strong>
                    <span>Cari magang, kerja paruh waktu, &amp; pantau lamaran.</span>
                </a>

                <a
                    href="{{ route('login', ['role' => 'perusahaan']) }}"
                    class="role-card role-card-perusahaan {{ $activeRole === 'perusahaan' ? 'is-active' : '' }}"
                    data-role-option="perusahaan"
                >
                    <span class="role-card-badge">Rekruter</span>
                    <strong>Aku Perusahaan</strong>
                    <span>Kelola lowongan &amp; seleksi kandidat mahasiswa.</span>
                </a>

                <a
                    href="{{ route('login', ['role' => 'admin']) }}"
                    class="role-card role-card-admin {{ $activeRole === 'admin' ? 'is-active' : '' }}"
                    data-role-option="admin"
                >
                    <span class="role-card-badge role-card-badge-admin">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        Pengelola
                    </span>
                    <strong>Aku Admin</strong>
                    <span>Verifikasi perusahaan, moderasi lowongan, &amp; laporan.</span>
                </a>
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

            <div class="role-form-panel" data-role-panel>
                <div class="selected-role-banner {{ $activeRole === 'admin' ? 'is-admin-banner' : '' }}" data-role-banner>
                    @if ($activeRole === 'admin')
                        <span class="admin-shield-inline" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                        </span>
                        Masuk melalui jalur khusus <strong>Admin KerjaYuk</strong>
                    @elseif ($activeRole === 'perusahaan')
                        Masuk melalui jalur <strong>Perusahaan</strong>
                    @elseif ($activeRole === 'pelamar')
                        Masuk melalui jalur <strong>Pelamar</strong>
                    @else
                        Pilih salah satu kartu peran di atas untuk menampilkan form masuk.
                    @endif
                </div>

                <form
                    method="POST"
                    action="{{ route('login') }}"
                    class="stack-form {{ $activeRole ? '' : 'is-hidden' }}"
                    data-auth-form
                >
                    @csrf
                    <input type="hidden" name="role" value="{{ $activeRole ?? 'pelamar' }}" data-role-input>

                    <div class="field">
                        <label for="email">Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="nama@kampus.ac.id"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Masukkan password"
                            required
                        >
                    </div>

                    <label class="checkbox-row">
                        <input type="checkbox" name="remember" value="1">
                        <span>Ingat saya di perangkat ini</span>
                    </label>

                    <button type="submit" class="btn btn-primary btn-block" data-submit-btn>
                        @if ($activeRole === 'admin')
                            Masuk sebagai Admin
                        @elseif ($activeRole === 'perusahaan')
                            Masuk sebagai Perusahaan
                        @else
                            Masuk sebagai Pelamar
                        @endif
                    </button>
                </form>
            </div>

            <p class="auth-switch">
                Belum punya akun?
                <a href="{{ route('register') }}">Daftar gratis di sini</a>
            </p>
        </section>
    </div>

    <script>
        (function () {
            var chooser = document.querySelector('[data-role-chooser]');
            var form = document.querySelector('[data-auth-form]');
            var roleInput = document.querySelector('[data-role-input]');
            var banner = document.querySelector('[data-role-banner]');
            var submitBtn = document.querySelector('[data-submit-btn]');
            if (!chooser || !form || !roleInput) return;

            var shieldSvg = '<span class="admin-shield-inline" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg></span> ';

            chooser.querySelectorAll('[data-role-option]').forEach(function (card) {
                card.addEventListener('click', function (e) {
                    e.preventDefault();
                    var role = card.getAttribute('data-role-option');
                    chooser.querySelectorAll('[data-role-option]').forEach(function (c) {
                        c.classList.toggle('is-active', c === card);
                    });
                    roleInput.value = role;
                    form.classList.remove('is-hidden');
                    if (banner) {
                        banner.classList.toggle('is-admin-banner', role === 'admin');
                        if (role === 'admin') {
                            banner.innerHTML = shieldSvg + 'Masuk melalui jalur khusus <strong>Admin KerjaYuk</strong>';
                        } else if (role === 'perusahaan') {
                            banner.innerHTML = 'Masuk melalui jalur <strong>Perusahaan</strong>';
                        } else {
                            banner.innerHTML = 'Masuk melalui jalur <strong>Pelamar</strong>';
                        }
                    }
                    if (submitBtn) {
                        if (role === 'admin') {
                            submitBtn.textContent = 'Masuk sebagai Admin';
                        } else if (role === 'perusahaan') {
                            submitBtn.textContent = 'Masuk sebagai Perusahaan';
                        } else {
                            submitBtn.textContent = 'Masuk sebagai Pelamar';
                        }
                    }
                });
            });
        })();
    </script>
@endsection
