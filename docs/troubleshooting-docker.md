# Troubleshooting Docker

- Container tidak sehat: cek log dengan docker compose logs app.
- Port 8081 bentrok: pastikan tidak ada aplikasi lain memakai port tersebut.
- Data hilang setelah redeploy: pastikan tidak menjalankan docker compose down -v.