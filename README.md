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
3. Jalankan seeder untuk mengisi data awal contoh:
   ```bash
   docker compose exec app php artisan db:seed
   ```
   Seeder bersifat *idempotent* (`firstOrCreate` / `updateOrCreate`), sehingga aman dijalankan berulang kali tanpa duplikasi data.
4. Akses aplikasi di `http://localhost:8081` dan cek kesehatan layanan di `http://localhost:8081/health`.

## Akun Contoh (Seeder)

| Role | Email | Password | Keterangan |
|---|---|---|---|
| `perusahaan` | `perusahaan@example.com` | `password` | Pemilik `PT Tech Nusantara` dengan 5 contoh lowongan |
| `pelamar` | `pelamar@example.com` | `password` | Akun mahasiswa pelamar |

## Menjalankan Pengujian
Jalankan seluruh unit/feature test via Docker:
```bash
docker build --target test -t kerjayuk:test .
```
