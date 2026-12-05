# Webhook GitHub

Webhook mengirim event push ke Jenkins agar build berjalan tanpa klik manual.
- Payload URL berakhir dengan /github-webhook/ (garis miring wajib).
- Content type application/json, event push saja.
- Delivery berhasil ditandai status 200 di Recent Deliveries.