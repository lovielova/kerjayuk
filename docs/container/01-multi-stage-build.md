# Build Multi-Stage

Dockerfile memiliki stage test untuk menjalankan php artisan test, dan stage final untuk runtime.
Dengan begitu pengujian ikut berjalan saat image dibangun di pipeline.