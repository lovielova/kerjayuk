# Panduan Pengujian

Pengujian otomatis dijalankan dengan php artisan test dan terdiri dari Feature test dan Unit test.

- Feature test menguji alur aplikasi (login, lamaran, review perusahaan, dan lainnya).
- Unit test menguji logika kecil, misalnya batas ukuran upload PDF 2 MB.

Test dijalankan otomatis di stage Test pada pipeline Jenkins. Jika ada test gagal, pipeline berhenti dan aplikasi tidak di-deploy.