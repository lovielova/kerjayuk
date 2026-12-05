# Catatan Container KerjaYuk

* 3 service: nginx (satu-satunya yang membuka port 8081), app, db (MySQL 8.4).
* Network backend internal; db hanya terjangkau dari app.
* Volume bernama: cv_files (CV upload) dan db_data (database).
* Healthcheck db dan app; depends_on memakai condition: service_healthy.
* Rahasia di .env (di-ignore Git); contoh variabel ada di .env.example.
* Jangan jalankan docker compose down -v karena menghapus volume CV dan database.