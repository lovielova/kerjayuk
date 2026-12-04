@extends('layouts.admin')

@section('title', 'Laporan Lowongan - Admin KerjaYuk')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="hero-badge">&#10022; Pelaporan Pelamar</span>
            <h1 style="margin: 0;">Laporan Lowongan</h1>
        </div>
    </div>

    <section class="card">
        <div class="empty-state" style="padding: 36px;">
            <h3>Belum ada laporan lowongan masuk</h3>
            <p style="margin-bottom: 0;">Laporan pelanggaran atau lowongan mencurigakan dari pelamar akan muncul di halaman ini.</p>
        </div>
    </section>
@endsection
