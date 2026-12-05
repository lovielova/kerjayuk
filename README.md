# KerjaYuk

Portal lowongan magang dan kerja paruh waktu untuk mahasiswa Indonesia.

## Stack Teknologi
- **Backend:** PHP 8.3, Laravel 11, Laravel Sanctum
- **Database:** MySQL 8.4 (produksi/Docker) & SQLite `:memory:` (PHPUnit)
- **Testing:** PHPUnit 11
- **Infrastruktur & CI/CD:** Docker (multi-stage), Docker Compose (`nginx`, `app`, `db`), Nginx, Jenkins

## Menjalankan Aplikasi dengan Docker Compose
1. Salin file contoh environment dan sesuaikan nilainya (jangan commit `.env`):
   ```bash
   cp .env.example .env
   ```
2. Jalankan stack container:
   ```bash
   docker compose up -d --build
   ```
3. Jalankan seeder untuk mengisi data awal contoh dan akun admin demo:
   ```bash
   docker compose exec app php artisan db:seed
   docker compose exec app php artisan db:seed --class=AdminSeeder
   ```
   Kedua seeder bersifat *idempotent* (`firstOrCreate` / `updateOrCreate`), sehingga aman dijalankan berulang kali tanpa duplikasi data.
4. Akses aplikasi di `http://localhost:8081` dan cek kesehatan layanan di `http://localhost:8081/health`.

## Akun Contoh (Hanya untuk Demo)

> **Catatan keamanan:** Password di bawah ini hanya untuk keperluan demo/lokal. Untuk akun admin, seeder membaca `ADMIN_PASSWORD` dari environment dengan fallback `password`. Jangan menaruh rahasia asli di repository.

| Role | Email | Password Demo | Jalur Masuk |
|---|---|---|---|
| `admin` | `admin@example.com` | `password` (atau `ADMIN_PASSWORD`) | `/login?role=admin` atau `/admin/login` |
| `perusahaan` | `perusahaan@example.com` | `password` | `/login` (pilih Aku Perusahaan) |
| `pelamar` | `pelamar@example.com` | `password` | `/login` (pilih Aku Pelamar) |

`DatabaseSeeder` otomatis memanggil `AdminSeeder` dan membuat akun contoh tambahan untuk status verifikasi perusahaan (`pending`, `revision`, `rejected`) secara *idempotent* tanpa menulis file fisik ke folder `storage/`.

## Menjalankan Pengujian
Jalankan seluruh unit/feature test via Docker:
```bash
docker build --target test -t kerjayuk:test .
```
