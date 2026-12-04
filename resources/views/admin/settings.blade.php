@extends('layouts.admin')

@section('title', 'Pengaturan Admin - KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Akun Administrator</span>
            <h1 style="margin: 0;">Pengaturan Admin</h1>
        </div>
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

    <div class="settings-grid">
        <section class="card">
            <h2 class="section-heading" style="margin-bottom: 12px;">Profil Administrator</h2>
            <form method="POST" action="{{ route('admin.settings.profile') }}" class="stack-form">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="admin_name">Nama</label>
                    <input id="admin_name" type="text" name="name" value="{{ old('name', $admin->name) }}" required>
                </div>

                <div class="field">
                    <label for="admin_email">Email</label>
                    <input id="admin_email" type="email" name="email" value="{{ old('email', $admin->email) }}" required>
                </div>

                <div>
                    <button type="submit" class="btn btn-primary">Simpan Profil Admin</button>
                </div>
            </form>
        </section>

        <section class="card">
            <h2 class="section-heading" style="margin-bottom: 12px;">Ganti Password Admin</h2>
            <form method="POST" action="{{ route('admin.settings.password') }}" class="stack-form">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="current_password">Password Lama</label>
                    <input id="current_password" type="password" name="current_password" required>
                </div>

                <div class="field">
                    <label for="password">Password Baru</label>
                    <input id="password" type="password" name="password" required>
                </div>

                <div class="field">
                    <label for="password_confirmation">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required>
                </div>

                <div>
                    <button type="submit" class="btn btn-secondary">Perbarui Password</button>
                </div>
            </form>
        </section>
    </div>
@endsection
