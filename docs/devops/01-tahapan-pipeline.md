# Tahapan Pipeline

Pipeline berjalan otomatis setiap ada push ke main: Test, Build Image, Push Image, Deploy, lalu Smoke Test.
Jika satu tahap gagal, tahap berikutnya tidak dijalankan.