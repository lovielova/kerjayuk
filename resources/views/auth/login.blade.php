@extends('layouts.app')

@section('title', 'Masuk - KerjaYuk')

@section('content')
    <div class="auth-wrap">
        <section class="card auth-card">
            <div class="auth-header">
                <span class="hero-badge">Halo lagi! &#10022;</span>
                <h1>Masuk ke KerjaYuk</h1>
                <p>Lanjutkan pencarian magang, cek status lamaran, atau kelola lowongan perusahaanmu.</p>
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

            <form method="POST" action="{{ route('login') }}" class="stack-form">
                @csrf

                <div class="field">
                    <label for="email">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="nama@kampus.ac.id"
                        required
                        autofocus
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

                <button type="submit" class="btn btn-primary btn-block">Masuk Sekarang</button>
            </form>

            <p class="auth-switch">
                Belum punya akun?
                <a href="{{ route('register') }}">Daftar gratis di sini</a>
            </p>
        </section>
    </div>
@endsection
