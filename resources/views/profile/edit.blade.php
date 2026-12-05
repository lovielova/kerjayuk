@extends('layouts.app')

@section('title', 'Profil & Pengaturan - KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Pengaturan Akun</span>
            <h1 style="margin: 0;">Profil &amp; Pengaturan</h1>
        </div>
        <div class="user-summary-badge">
            <span class="company-avatar" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div>
                <strong>{{ $user->name }}</strong>
                <div style="font-size: 0.85rem; color: var(--plum-muted);">{{ strtoupper($user->role) }}</div>
            </div>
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

    @if ($user->role === 'pelamar' && $completion !== null)
        <section class="card completion-card" style="margin-bottom: 20px;">
            <div class="results-bar" style="margin-bottom: 10px;">
                <h2 class="section-heading">Kelengkapan Profil Pelamar</h2>
                <span class="results-count">{{ $completion }}% Lengkap</span>
            </div>
            <div class="progress-track" role="progressbar" aria-valuenow="{{ $completion }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-fill" style="width: {{ $completion }}%;"></div>
            </div>
            <p class="apply-text" style="margin: 10px 0 0;">
                Lengkapi data kampus, jurusan, portofolio/LinkedIn, dan bio singkat agar perusahaan makin yakin melirik profilmu!
            </p>
        </section>
    @endif

    <div class="settings-grid">
        <section class="card">
            <h2 class="section-heading" style="margin-bottom: 14px;">Informasi Akun</h2>
            <form method="POST" action="{{ route('profile.account.update') }}" class="stack-form">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="name">Nama</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                </div>

                <button type="submit" class="btn btn-primary">Simpan Info Akun</button>
            </form>
        </section>

        <section class="card">
            <h2 class="section-heading" style="margin-bottom: 14px;">Ganti Password</h2>
            <form method="POST" action="{{ route('profile.password.update') }}" class="stack-form">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="current_password">Password Lama</label>
                    <input id="current_password" type="password" name="current_password" required>
                </div>

                <div class="field">
                    <label for="new_password">Password Baru</label>
                    <input id="new_password" type="password" name="password" required>
                </div>

                <div class="field">
                    <label for="new_password_confirmation">Konfirmasi Password Baru</label>
                    <input id="new_password_confirmation" type="password" name="password_confirmation" required>
                </div>

                <button type="submit" class="btn btn-secondary">Perbarui Password</button>
            </form>
        </section>
    </div>

    @if ($user->role === 'pelamar')
        <section class="card" style="margin-top: 20px;">
            <h2 class="section-heading" style="margin-bottom: 14px;">Detail Profil Mahasiswa / Pelamar</h2>
            <form method="POST" action="{{ route('profile.pelamar.update') }}" class="stack-form">
                @csrf
                @method('PUT')

                <div class="form-row-2">
                    <div class="field">
                        <label for="phone">Nomor Telepon</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812xxxxxxxx">
                    </div>

                    <div class="field">
                        <label for="kota">Kota Domisili</label>
                        <input id="kota" type="text" name="kota" value="{{ old('kota', $user->kota) }}" placeholder="Contoh: Yogyakarta">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="kampus">Kampus / Universitas</label>
                        <input id="kampus" type="text" name="kampus" value="{{ old('kampus', $user->kampus) }}" placeholder="Contoh: Universitas Gadjah Mada">
                    </div>

                    <div class="field">
                        <label for="jurusan">Jurusan / Program Studi</label>
                        <input id="jurusan" type="text" name="jurusan" value="{{ old('jurusan', $user->jurusan) }}" placeholder="Contoh: Teknik Informatika">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="tahun_lulus">Perkiraan / Tahun Lulus</label>
                        <input id="tahun_lulus" type="number" name="tahun_lulus" value="{{ old('tahun_lulus', $user->tahun_lulus) }}" placeholder="2027" min="1980" max="2040">
                    </div>

                    <div class="field">
                        <label for="portfolio_url">Tautan Portofolio (URL)</label>
                        <input id="portfolio_url" type="url" name="portfolio_url" value="{{ old('portfolio_url', $user->portfolio_url) }}" placeholder="https://portofolio-kamu.dev">
                    </div>
                </div>

                <div class="field">
                    <label for="linkedin_url">Tautan LinkedIn (URL)</label>
                    <input id="linkedin_url" type="url" name="linkedin_url" value="{{ old('linkedin_url', $user->linkedin_url) }}" placeholder="https://linkedin.com/in/username">
                </div>

                <div class="field">
                    <label for="bio">Bio Singkat</label>
                    <textarea id="bio" name="bio" placeholder="Ceritakan minat karier, skill utama, dan kesiapan magang/part-time...">{{ old('bio', $user->bio) }}</textarea>
                </div>

                <div>
                    <button type="submit" class="btn btn-green">Simpan Profil Pelamar</button>
                </div>
            </form>
        </section>
    @elseif ($user->role === 'perusahaan' && $company)
        <section class="card" style="margin-top: 20px;">
            <div class="results-bar" style="margin-bottom: 14px;">
                <h2 class="section-heading">Profil Perusahaan</h2>
                <a href="{{ route('companies.show', $company->id) }}" class="btn btn-outline btn-sm">Lihat Halaman Publik</a>
            </div>
            <form method="POST" action="{{ route('profile.company.update') }}" enctype="multipart/form-data" class="stack-form">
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
                        <input id="pic_nama" type="text" name="pic_nama" value="{{ old('pic_nama', $company->pic_nama ?: $user->name) }}">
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
                    <input id="kontak" type="text" name="kontak" value="{{ old('kontak', $company->kontak) }}" placeholder="Email HR / WhatsApp kantor">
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
                            Dokumen tersimpan ({{ $company->documents->count() }}):
                            <a href="{{ route('company.documents.download', $company->documents->first()->id) }}">
                                {{ $company->documents->first()->original_name }}
                            </a>
                        </small>
                    @endif
                </div>

                <div>
                    <button type="submit" class="btn btn-green">Simpan Profil Perusahaan</button>
                </div>
            </form>
        </section>
    @endif

    <section class="card danger-card" style="margin-top: 20px;">
        <h2 class="section-heading" style="margin-bottom: 8px;">Hapus Akun</h2>
        <p class="apply-text">
            Menghapus akun bersifat permanen dan akan menghapus data pribadi beserta relasi milikmu saja. Masukkan password untuk konfirmasi.
        </p>
        <form method="POST" action="{{ route('profile.destroy') }}" class="filter-form" style="grid-template-columns: 1fr auto;">
            @csrf
            @method('DELETE')

            <div class="field">
                <label for="delete_password">Konfirmasi Password</label>
                <input id="delete_password" type="password" name="password" placeholder="Masukkan password akun" required>
            </div>

            <button type="submit" class="btn btn-danger">Hapus Akun Permanen</button>
        </form>
    </section>
@endsection
