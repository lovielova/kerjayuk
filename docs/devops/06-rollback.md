# Rollback

Jika versi baru bermasalah, buat PR revert (git revert) lalu merge.
Pipeline otomatis membangun dan men-deploy ulang. Jangan memakai force push.
Image lama tetap tersedia di Docker Hub berdasarkan tag nomor build.