# Pipeline CI/CD Jenkins KerjaYuk

Pipeline dijalankan Jenkins (Docker) dan dipicu otomatis oleh webhook GitHub setiap ada push ke branch main.

## Tahapan
1. Test: menjalankan php artisan test di dalam container (target test pada Dockerfile).
2. Build Image: membuat image dengan tag nomor build dan latest.
3. Push Image: mengirim image ke Docker Hub memakai credential dockerhub-credentials.
4. Deploy: docker compose up -d memakai file .env dari credential kerjayuk-env.
5. Smoke Test: memeriksa endpoint /health.

## Aturan
- Jika Test gagal, image tidak di-push dan Deploy dilewati, sehingga aplikasi lama tetap berjalan.
- Secret tidak disimpan di repository, hanya di Jenkins Credentials.