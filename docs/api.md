# REST API untuk APK Pelanggan

Base URL: `http://IP-SERVER:8000/api` · JSON · token `Authorization: Bearer <token>` (kecuali register/login).
Hanya peran **Pelanggan**. Error: `{"message": "...", ...}` dengan status 401/403/404/409/422.

| Method | Path | Keterangan |
|---|---|---|
| GET | /ping | cek server hidup |
| POST | /auth/register | `{nama, phone, password}` (password min 8; HP unik) → 201 + token |
| POST | /auth/login | `{phone, password}` → token, `must_change_password` |
| POST | /auth/logout | cabut token |
| POST | /auth/change-password | `{password_lama, password_baru}` |
| GET | /me | profil |
| GET | /menu?kategori=&q= | menu aktif + `status` (Tersedia/Habis/Tanpa resep), `bisa_dipesan`. Tanpa resep/HPP/margin |
| POST | /pesanan | `{meja:1-10, metode_bayar:"Tunai"|"QRIS", catatan?, items:[{menu_id, qty}]}` → 201 |
| GET | /pesanan | pesanan milik sendiri |
| GET | /pesanan/{id} (/struk) | status + struk; milik orang lain → 404 |
| POST | /pesanan/{id}/batal | selalu 403 (Pelanggan tidak boleh membatalkan) |

Kode khusus: login dengan password sementara → semua endpoint selain `/me`, `/auth/change-password`,
`/auth/logout` menjawab 403 `{"code":"MUST_CHANGE_PASSWORD"}` sampai password diganti.
Stok kurang → 422 `{"message":"Stok bahan tidak cukup: ...","kekurangan":[{bahan,satuan,dibutuhkan,tersedia,kurang}]}`.
Sudah ada pesanan Baru → 409.

```bash
curl -X POST http://localhost:8000/api/auth/login -H "Content-Type: application/json" \
  -d '{"phone":"081200000001","password":"Pelanggan#2026"}'
curl http://localhost:8000/api/menu -H "Authorization: Bearer TOKEN"
curl -X POST http://localhost:8000/api/pesanan -H "Authorization: Bearer TOKEN" -H "Content-Type: application/json" \
  -d '{"meja":4,"metode_bayar":"Tunai","catatan":"less ice","items":[{"menu_id":3,"qty":2}]}'
```
