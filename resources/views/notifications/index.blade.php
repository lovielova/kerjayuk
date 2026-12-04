@extends('layouts.app')

@section('title', 'Notifikasi - KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Kabar Terbaru</span>
            <h1 style="margin: 0;">Notifikasi</h1>
        </div>
        @if ($notifications->whereNull('read_at')->isNotEmpty())
            <form method="POST" action="{{ route('notifications.readAll') }}" class="inline-form">
                @csrf
                <button type="submit" class="btn btn-secondary">Tandai Semua Dibaca</button>
            </form>
        @endif
    </div>

    <section class="card">
        @if ($notifications->isEmpty())
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true">&#10022;</div>
                <h3>Belum ada notifikasi</h3>
                <p>Notifikasi seputar lamaran, pesan baru, tindak lanjut, dan verifikasi akan muncul di sini.</p>
            </div>
        @else
            <div class="stack-form">
                @foreach ($notifications as $notification)
                    @php
                        $data = $notification->data;
                        $isUnread = $notification->read_at === null;
                    @endphp
                    <article class="notif-item {{ $isUnread ? 'is-unread' : '' }}">
                        <div class="job-header" style="margin-bottom: 6px;">
                            <div>
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    @if ($isUnread)
                                        <span class="badge badge-intern">Baru</span>
                                    @endif
                                    <strong>{{ $data['title'] ?? 'Notifikasi' }}</strong>
                                </div>
                                <p class="description" style="margin: 4px 0 0;">{{ $data['message'] ?? '' }}</p>
                                <div style="font-size: 0.8rem; color: var(--plum-muted); margin-top: 4px;">
                                    {{ $notification->created_at->format('d M Y H:i') }}
                                </div>
                            </div>

                            <div class="table-actions">
                                @if (! empty($data['url']))
                                    <a href="{{ $data['url'] }}" class="btn btn-outline btn-sm">Buka</a>
                                @endif

                                @if ($isUnread)
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="inline-form">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm">Tandai Dibaca</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
