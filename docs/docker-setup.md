# Setup Docker KerjaYuk

Aplikasi berjalan dengan Docker Compose yang terdiri dari tiga service: app (Laravel PHP-FPM), db (MySQL), dan nginx.

- Hanya nginx yang dibuka ke host, yaitu port 8081 yang diarahkan ke port 80 container.
- Service app dan db hanya bisa diakses dari jaringan internal Compose.
- Setiap service memiliki healthcheck, dan nginx menunggu app sehat sebelum menerima trafik.

## Perintah umum
- Menjalankan: docker compose up -d
- Melihat status: docker compose ps
- Menghentikan tanpa menghapus data: docker compose down