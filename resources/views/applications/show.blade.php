@extends('layouts.app')

@section('title', 'Detail Lamaran - KerjaYuk')

@section('content')
    <div class="back-row">
        @if (auth()->user()->role === 'perusahaan')
            <a href="{{ route('company.jobs.applications', $application->job_id) }}" class="back-link">&larr; Kembali ke Pipeline Pelamar</a>
        @else
            <a href="{{ route('applications.my') }}" class="back-link">&larr; Kembali ke Lamaran Saya</a>
        @endif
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

    <section class="card" style="margin-bottom: 20px;">
        <div class="detail-header" style="margin-bottom: 14px;">
            <div>
                <span class="badge badge-{{ strtolower($application->status) }}" style="margin-bottom: 8px;">{{ $application->status }}</span>
                <h1 class="detail-title" style="margin-bottom: 4px;">{{ $application->job?->judul ?? 'Lowongan' }}</h1>
                <p class="detail-company">
                    {{ $application->job?->company?->nama ?? 'Perusahaan' }} &middot; Pelamar: <strong>{{ $application->user?->name }}</strong>
                </p>
            </div>
            <a href="{{ route('applications.cv', $application->id) }}" class="btn btn-outline">Unduh CV</a>
        </div>

        @if ($application->pesan)
            <p class="description"><strong>Pesan awal pelamar:</strong> {{ $application->pesan }}</p>
        @endif
    </section>

    @if ($application->status === \App\Models\Application::STATUS_DITERIMA)
        <section class="card accepted-card" style="margin-bottom: 20px;">
            @if (auth()->user()->role === 'pelamar')
                <span class="apply-pill">&#9733; Selamat!</span>
                <h2 style="margin: 0 0 8px;">Selamat, kamu diterima!</h2>

                @if ($application->hasFollowup())
                    <p class="apply-text">Perusahaan sudah menjadwalkan tindak lanjut berikutnya. Silakan konfirmasi kehadiranmu di bawah ini.</p>

                    <div class="detail-meta-strip" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));">
                        <div class="detail-meta-box">
                            <span class="meta-label">Jenis Tindak Lanjut</span>
                            <span class="meta-value">{{ ucfirst($application->followup_type) }}</span>
                        </div>
                        <div class="detail-meta-box">
                            <span class="meta-label">Tanggal &amp; Jam</span>
                            <span class="meta-value">{{ $application->followup_at->format('d M Y, H:i') }}</span>
                        </div>
                        <div class="detail-meta-box">
                            <span class="meta-label">Lokasi / Tautan</span>
                            <span class="meta-value">{{ $application->followup_location }}</span>
                        </div>
                        <div class="detail-meta-box">
                            <span class="meta-label">Kontak PIC</span>
                            <span class="meta-value">{{ $application->followup_pic }}</span>
                        </div>
                    </div>

                    @if ($application->followup_notes)
                        <p class="description" style="margin-bottom: 16px;"><strong>Catatan Perusahaan:</strong> {{ $application->followup_notes }}</p>
                    @endif

                    @if ($application->followup_response)
                        <p style="margin: 0 0 12px; font-weight: 800;">
                            Respons kamu saat ini:
                            <span class="badge {{ $application->followup_response === 'hadir' ? 'badge-open' : 'badge-closed' }}">
                                {{ $application->followup_response === 'hadir' ? 'Konfirmasi Hadir' : 'Tidak Bisa Hadir' }}
                            </span>
                        </p>
                    @endif

                    <div class="table-actions">
                        <form method="POST" action="{{ route('applications.followup.respond', $application->id) }}" class="inline-form">
                            @csrf
                            <input type="hidden" name="response" value="hadir">
                            <button type="submit" class="btn btn-green">Konfirmasi hadir</button>
                        </form>

                        <form method="POST" action="{{ route('applications.followup.respond', $application->id) }}" class="inline-form">
                            @csrf
                            <input type="hidden" name="response" value="tidak_hadir">
                            <button type="submit" class="btn btn-danger">Tidak bisa hadir</button>
                        </form>
                    </div>
                @else
                    <p class="apply-text" style="margin-bottom: 0;">
                        Perusahaan sedang menyiapkan jadwal wawancara / onboarding untukmu. Cek lagi secara berkala ya!
                    </p>
                @endif
            @else
                <span class="apply-pill">&#10022; Tindak Lanjut Kandidat</span>
                <h2 style="margin: 0 0 8px;">Atur Tindak Lanjut (Wawancara / Onboarding)</h2>

                @if ($application->followup_response)
                    <div class="alert alert-success" style="margin-bottom: 14px;">
                        Respons pelamar: <strong>{{ $application->followup_response === 'hadir' ? 'Konfirmasi Hadir' : 'Tidak Bisa Hadir' }}</strong>
                        @if ($application->followup_responded_at)
                            ({{ $application->followup_responded_at->format('d M Y H:i') }})
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('company.applications.followup', $application->id) }}" class="stack-form">
                    @csrf
                    @method('PUT')

                    <div class="form-row-2">
                        <div class="field">
                            <label for="followup_type">Jenis Tindak Lanjut</label>
                            <select id="followup_type" name="followup_type" required>
                                <option value="wawancara" @selected(old('followup_type', $application->followup_type) === 'wawancara')>Wawancara</option>
                                <option value="onboarding" @selected(old('followup_type', $application->followup_type) === 'onboarding')>Onboarding</option>
                            </select>
                        </div>

                        <div class="field">
                            <label for="followup_at">Tanggal &amp; Jam</label>
                            <input
                                id="followup_at"
                                type="datetime-local"
                                name="followup_at"
                                value="{{ old('followup_at', $application->followup_at?->format('Y-m-d\TH:i')) }}"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="field">
                            <label for="followup_location">Lokasi atau Tautan Meeting</label>
                            <input
                                id="followup_location"
                                type="text"
                                name="followup_location"
                                value="{{ old('followup_location', $application->followup_location) }}"
                                placeholder="https://meet.google.com/... atau alamat kantor"
                                required
                            >
                        </div>

                        <div class="field">
                            <label for="followup_pic">Kontak PIC</label>
                            <input
                                id="followup_pic"
                                type="text"
                                name="followup_pic"
                                value="{{ old('followup_pic', $application->followup_pic) }}"
                                placeholder="Contoh: Kak Rina (0812xxxx)"
                                required
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="followup_notes">Catatan Tambahan (opsional)</label>
                        <textarea id="followup_notes" name="followup_notes">{{ old('followup_notes', $application->followup_notes) }}</textarea>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary">Simpan Tindak Lanjut</button>
                    </div>
                </form>
            @endif
        </section>
    @endif

    <section class="card">
        <div class="results-bar">
            <h2 class="section-heading">&#10022; Percakapan Lamaran</h2>
        </div>

        @if (! $application->canMessage())
            <p class="apply-text" style="margin-bottom: 0;">
                Fitur percakapan akan terbuka otomatis setelah lamaran berstatus <strong>DITINJAU</strong>.
            </p>
        @else
            <div class="message-list">
                @forelse ($application->messages as $msg)
                    @php $isMine = $msg->user_id === auth()->id(); @endphp
                    <div class="message-bubble {{ $isMine ? 'is-mine' : 'is-other' }}">
                        <div class="message-meta">
                            <strong>{{ $msg->user?->name ?? 'Pengguna' }}</strong>
                            <span>{{ $msg->user?->role === 'perusahaan' ? 'Perusahaan' : 'Pelamar' }} &middot; {{ $msg->created_at->format('d M Y H:i') }}</span>
                        </div>
                        <p class="description">{{ $msg->body }}</p>
                    </div>
                @empty
                    <p class="apply-text">Belum ada pesan. Mulai percakapan seputar lamaran ini di bawah!</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('applications.messages.store', $application->id) }}" class="stack-form" style="margin-top: 16px;">
                @csrf
                <div class="field">
                    <label for="body">Tulis Pesan</label>
                    <textarea id="body" name="body" placeholder="Tulis pesan untuk {{ auth()->user()->role === 'perusahaan' ? 'pelamar' : 'perusahaan' }} (2-1500 karakter)..." required>{{ old('body') }}</textarea>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Kirim Pesan</button>
                </div>
            </form>
        @endif
    </section>
@endsection
