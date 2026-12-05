# Tunnel Ngrok

Jenkins berjalan di localhost sehingga tidak bisa dijangkau GitHub secara langsung.
Ngrok membuat URL publik yang meneruskan trafik ke port 8080.
Jika tunnel mati, webhook akan gagal dan build tidak terpicu otomatis.