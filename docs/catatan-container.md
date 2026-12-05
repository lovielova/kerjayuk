# Catatan Container Engineer

- Image aplikasi dibuild multi-stage: stage test untuk menjalankan test, stage final untuk runtime.
- Image dipublikasikan ke Docker Hub dengan dua tag: nomor build dan latest.
- Service app, db, dan nginx memakai healthcheck agar deploy dianggap berhasil hanya jika semuanya sehat.