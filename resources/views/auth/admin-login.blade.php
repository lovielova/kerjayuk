@extends('layouts.app')

@section('title', 'Masuk Admin - KerjaYuk')

@section('content')
    <div class="auth-wrap">
        <section class="card auth-card">
            <div class="auth-header">
                <span class="hero-badge">Panel Khusus Admin &#9733;</span>
                <h1>Masuk Admin KerjaYuk</h1>
                <p>Jalur masuk khusus administrator untuk verifikasi perusahaan dan moderasi platform.</p>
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

            <form method="POST" action="{{ route('admin.login.submit') }}" class="stack-form">
                @csrf

                <div class="field">
                    <label for="email">Email Admin</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="admin@example.com"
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
                        placeholder="Masukkan password admin"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Masuk ke Panel Admin</button>
            </form>

            <p class="auth-switch">
                Bukan admin?
                <a href="{{ route('login') }}">Kembali ke halaman masuk pengguna</a>
            </p>
        </section>
    </div>
@endsection
