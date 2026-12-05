# Volume dan Persistensi Data

Data penting disimpan di named volume agar tidak hilang saat container diganti:

- kerjayuk_db_data: data database MySQL.
- kerjayuk_cv_files: file CV dan dokumen PDF yang diunggah pengguna.

## Peringatan
Jangan menjalankan docker compose down -v kecuali memang ingin menghapus seluruh data, karena opsi -v ikut menghapus volume.