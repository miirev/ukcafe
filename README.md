# Kedai Kopi Senja — Backend (UKK RPL 2026/2027 · Soal 3 Varian C Kafe)

## 1. Ringkasan
Sistem pemesanan dan stok untuk **Kedai Kopi Senja** (klien: Kak Rani). Pengguna: **Kasir** dan **Manajer** (web desktop),
**Pelanggan** (APK Android lewat REST API). Masalah utama klien: pesanan tertulis di kertas, stok baru diketahui setelah tutup,
dan harga bahan berubah-ubah sehingga untung per menu tidak jelas. Alur yang dibangun: pesanan dibuat Kasir/Pelanggan →
stok bahan terpotong otomatis menurut resep (kebutuhan seluruh item dihitung gabungan) → status Baru→Diproses→Selesai →
struk dengan service 5% dan pajak 10% yang dibekukan saat pesanan dibuat. Manajer mengelola bahan/menu/resep/stok masuk,
melihat HPP-margin dan laporan; harga bahan diambil dari layanan Supplier dengan fallback ke harga tersimpan.

> Isi bagian ini dengan kata-kata Anda sendiri sebelum dikumpulkan.

## 2. Teknologi
PHP 8.2+ · **Laravel 11** · **MySQL (XAMPP/MariaDB)** · Blade + JavaScript biasa (tanpa library) untuk web · REST API stateless
dengan token Bearer (sha256) untuk APK. Teknologi APK: *(isi, mis. Flutter / Kotlin)*.
Alasan: Laravel menyediakan routing, validasi, Eloquent, migrasi dan seeder yang rapi; MySQL bawaan XAMPP.

## 3. Cara menjalankan server (Windows + XAMPP)
Prasyarat: XAMPP (PHP ≥ 8.2, MySQL aktif), [Composer](https://getcomposer.org), internet untuk `composer install`.
1. Salin folder proyek ke mana saja (mis. `C:\xampp\htdocs\ukcafe`), start **MySQL** di XAMPP Control Panel.
2. Salin `.env.example` → `.env` (sudah ada `.env` siap pakai di paket ini), lalu isi: `APP_KEY` (jalankan `php artisan key:generate`),
   `LAYANAN_URL` dan `LAYANAN_API_KEY` (dari dokumen API key). **Jangan commit `.env`.**
3. Jalankan **`setup.bat`** (atau manual):
   ```
   mysql -u root -e "CREATE DATABASE ukcafe CHARACTER SET utf8mb4"
   composer install
   php artisan migrate
   php artisan db:seed                          # master kategori + akun uji
   php artisan import:awal                      # impor bahan.csv, menu.csv, resep.csv (+ laporan baris yang dilewati)
   php artisan db:seed --class=DemoSeeder       # data demo: Susu UHT = 0,3 liter (300 ml)
   ```
4. Jalankan **`run.bat`** (`php artisan serve --host=0.0.0.0 --port=8000`) → buka http://localhost:8000
   Alternatif Apache: arahkan DocumentRoot/VirtualHost ke folder `public/`.
5. Uji fallback Supplier: ubah `LAYANAN_URL` atau satu huruf `LAYANAN_API_KEY` di `.env`, restart server, buka
   Dashboard/Bahan/Menu → sistem tetap jalan dan menampilkan "Memakai harga tersimpan" + tanggal pembaruan.
   (Percobaan otomatis dibatasi 1×/menit; tombol **Perbarui harga dari Supplier** langsung mencoba.)

**Catatan alamat Supplier:** dokumen memuat dua ejaan: tabel `ukksmkn1katapang.nextit.co.id` dan contoh `.env`/curl
`ukksmkn1katapang.next-it.co.id`. Coba keduanya dengan curl dan pakai yang menjawab:
`curl -H "X-API-Key: <key>" https://<host>/kafe/harga-bahan`.

## 4. Cara memasang APK
Letakkan file APK di folder `/apk` (pastikan ikut ter-commit). Pasang di HP, lalu atur alamat server di APK ke
`http://IP-LAPTOP:8000/api` (cek IP dengan `ipconfig`; HP dan laptop satu WiFi; izinkan port 8000 di Windows Firewall).
APK yang memanggil `localhost` tidak bisa menghubungi server. Dokumentasi endpoint: `docs/api.md`.

## 5. Akun uji
| Peran | Login | Password |
|---|---|---|
| Manajer | `manajer` | `Manajer#2026` |
| Kasir | `kasir` | `Kasir#2026` |
| Pelanggan (APK) | `081200000001` | `Pelanggan#2026` |

## 6. Letak berkas
- Migrasi: `database/migrations/` · Seeder master+akun: `database/seeders/DatabaseSeeder.php`
- Impor data awal: `app/Console/Commands/ImportDataAwal.php` (`php artisan import:awal`), CSV di `database/data/awal/`
- Seeder data demo: `database/seeders/DemoSeeder.php` → `php artisan db:seed --class=DemoSeeder` (CSV: `database/data/seed/`). Bahan yang disiapkan: **Susu UHT = 300 ml**. Idempotent (stok diset, bukan ditambah).
- Logika pesanan/stok: `app/Services/OrderService.php` · Supplier: `app/Services/SupplierService.php`
- Web: `app/Http/Controllers/Web/*`, `resources/views/*` · API: `app/Http/Controllers/Api/*`, `routes/api.php`
- ERD: `docs/erd.md` · UML: `docs/uml.md`

## 7. Keputusan saya ("Anda tentukan sendiri")
- **Nomor HP:** spasi/strip dibuang, `+62`/`62` → `0`; hanya angka, diawali `08`, 10–13 digit, unik. Huruf atau <10 digit ditolak.
- **Satuan dasar:** kg→g (×1000), liter→ml (×1000); stok dikonversi dan harga per satuan dibagi 1000 (Rp180.000/kg → Rp180/g). Stok ditampilkan dalam satuan dasar (0,3 liter = 300 ml).
- **Data awal belum rapi:** nama bahan ganda (beda huruf/spasi) dilewati; baris dengan satuan/angka/kategori tidak valid dilewati; semua dilaporkan di terminal. Batas minimum awal = 0.
- **Pencocokan nama bahan di resep:** sama persis (lower+trim); jika tidak, jarak Levenshtein ≤ max(1, panjang/10) dan harus ada **satu** kandidat terdekat. "Biji kopi arabica" → "Biji kopi arabika"; "Susu oat" (jarak 2 ke "Susu UHT") dan "Sirup vanila" tidak terdaftar → tidak diimpor.
- **Cara menyimpan harga transaksi:** `order_items.harga` + `orders.subtotal/service/pajak/total` dibekukan saat pesanan dibuat.
- **Menu "Habis":** dihitung otomatis dari stok vs takaran 1 porsi (status turunan, selalu konsisten).
- **Laporan:** default hanya pesanan **Selesai**; opsi "Semua kecuali batal". HPP laporan = HPP menu saat ini (harga bahan terbaru) × jumlah terjual.
- **Password sementara reset:** `Senja` + 4 digit acak, `must_change_password=true`; selama itu API menjawab 403 `MUST_CHANGE_PASSWORD`.
- **Pesanan orang lain di API:** dijawab 404.

## 8. Lembar self-check
**Isi kolom Klaim hanya setelah Anda menguji sendiri.** Klaim berlebihan merugikan nilai.

| No | Butir | Klaim | Langkah uji singkat |
|---|---|---|---|
| 1 | Kelola bahan, menu (nonaktif), resep | Ya | Manajer → Bahan: tambah nama ganda "SUSU uht " ditolak; Menu: buat menu, tambah 2 bahan, nonaktifkan |
| 2 | Stok masuk, minimum, menipis | Ya | Bahan → Catat stok masuk; atur minimum; badge Menipis & Dashboard ikut berubah |
| 3 | Pesanan multi item, stok terpotong | Ya | Kasir → Buat pesanan 2 menu; cek stok di Manajer; menu tanpa resep/nonaktif tidak muncul bisa dipesan |
| 4 | Ditolak bila stok kurang (gabungan) | Ya | Setelah seeder demo Susu UHT=300 ml: dalam SATU pesanan pilih 2 Latte + 1 Cappuccino (butuh 420 ml susu gabungan) → ditolak, daftar kekurangan tampil |
| 5 | Menu otomatis Habis | Ya | Habiskan bahan → menu berstatus Habis di Daftar menu |
| 6 | Status berjenjang, batal | Ya | Ubah Baru→Diproses→Selesai; loncat ditolak; Batalkan saat Baru → stok kembali; Manajer ditolak (403) |
| 7 | Struk & harga beku | Ya | Pesan, ubah harga menu, buka struk lama: angka tetap; 100.000 → 5.000 → 10.500 → 115.500 |
| 8 | HPP & margin | Ya | Manajer → Menu & resep |
| 9 | Laporan & hak akses | Ya | Kasir buka `/manajer/laporan` → 403; Manajer buka `/kasir/pesanan/baru` → 403 |
| 10 | Data awal CSV | Ya | `php artisan import:awal` → lihat laporan; cek satuan, resep Flat White, tanpa Susu oat/Sirup vanila |
| 11 | Integrasi Supplier + fallback | Ya | Tombol "Perbarui harga"; ubah API key salah → tetap jalan + tanggal harga |
| 12 | Akun pelanggan (APK) | *Backend siap — klaim Ya hanya bila APK sudah ada* | `docs/api.md` |
| 13 | Pelanggan memesan (APK) | *idem* | POST /api/pesanan; pesanan Baru kedua → 409 |
| 14 | Pelanggan memantau status/struk | *idem* | GET /api/pesanan/{id}; milik orang lain → 404 |

Fitur opsional dikerjakan: **O4** (jam ramai di Laporan). O1, O2, O3, O5 belum.

## 9. Belum selesai / keterbatasan
- APK Android belum disertakan (harus dibuat terpisah); proyek ini hanya backend web + REST API.
- Paket ini belum pernah dijalankan oleh pembuatnya sebelum diserahkan: **jalankan dan uji seluruh butir** sebelum mengklaim.
- *(tambahkan temuan Anda sendiri)*

## 10. Referensi dan bantuan
Dibuat dengan bantuan AI (Claude) untuk kerangka Laravel, layanan pesanan/stok, impor CSV, dan tampilan. *Tuliskan apa yang
Anda pelajari/ubah sendiri — Anda harus bisa menjelaskan setiap bagian saat walkthrough.*
