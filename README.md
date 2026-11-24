Kedai Kopi Senja — Sistem Pemesanan & Stok (UKK RPL 2026/2027 · Soal 3 Varian C Kafe)
1. Ringkasan

Kedai Kopi Senja (klien: Kak Rani) mencatat pesanan di kertas dan baru menghitung stok setelah tutup, sehingga sering terjadi pesanan sudah dibayar tetapi bahan ternyata habis. Harga bahan juga berubah-ubah, jadi untung tiap menu tidak jelas. Sistem ini dipakai oleh Kasir dan Manajer lewat web desktop, dan Pelanggan lewat REST API (aplikasi APK Android untuk Pelanggan tidak saya buat). Alurnya: pesanan masuk → stok bahan langsung terpotong sesuai resep (kebutuhan semua item dalam satu pesanan dihitung gabungan; kalau kurang, pesanan ditolak dan bahan yang kurang ditampilkan) → status Baru → Diproses → Selesai (batal hanya saat Baru, stok kembali) → struk berisi subtotal, service 5%, pajak 10%, dan total yang dibekukan saat pesanan dibuat. Manajer mengelola bahan, menu, resep, stok masuk, melihat HPP/margin dan laporan. Harga bahan diambil dari layanan Supplier; bila layanan mati, dipakai harga terakhir beserta tanggal pembaruannya.

2. Teknologi
Server & web: PHP 8.2+, Laravel 11, Blade + JavaScript biasa. Alasan: routing, validasi, Eloquent, migrasi, dan seeder sudah tersedia.
Database: MySQL/MariaDB (XAMPP), dengan foreign key, UNIQUE, dan CHECK constraint.
API untuk APK: REST JSON stateless dengan token Bearer (disimpan sebagai hash sha256).
APK Android: tidak dibuat (lihat bagian 9). REST API untuk Pelanggan tetap disediakan dan bisa diuji dengan curl/Postman.
3. Cara menjalankan server (Windows + XAMPP)

Prasyarat: XAMPP (PHP ≥ 8.2, MySQL aktif), Composer, internet untuk composer install.

Clone repositori, masuk ke foldernya, lalu start MySQL di XAMPP.
Buat file .env di root proyek (file ini tidak ikut repositori). Isi minimal:
APP_NAME="Kedai Kopi Senja"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ukcafe
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync

LAYANAN_URL=https://<host-supplier>/kafe
LAYANAN_API_KEY=<API key dari panitia>
LAYANAN_TIMEOUT=5
LAYANAN_THROTTLE=60
Jalankan perintah berikut satu per satu:
mysql -u root -e "CREATE DATABASE ukcafe CHARACTER SET utf8mb4"
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed --class=MasterKategoriSeeder    # kategori menu
php artisan db:seed --class=AkunSeeder              # akun Kasir, Manajer, Pelanggan uji
php artisan import:awal                             # impor bahan.csv, menu.csv, resep.csv (laporan baris yang dilewati tampil di terminal)
php artisan db:seed --class=DemoSeeder              # seeder demo: Susu UHT = 0,3 liter (300 ml)

Gunakan perintah per kelas seperti di atas. php artisan db:seed tanpa --class (dan setup.bat/setup.sh) juga memanggil CsvSeeder, yaitu pengimpor CSV lama yang kurang lengkap; lihat bagian 9.

Jalankan php artisan serve --host=0.0.0.0 --port=8000 (atau run.bat), lalu buka http://127.0.0.1:8000/login
Uji fallback Supplier: ubah LAYANAN_URL atau satu huruf LAYANAN_API_KEY di .env, restart server, lalu buka Dashboard/Bahan/Menu. Sistem tetap jalan dan menampilkan keterangan memakai harga tersimpan beserta tanggal pembaruannya. Percobaan otomatis dibatasi 1× per menit; tombol Perbarui harga dari Supplier langsung mencoba.

Catatan alamat Supplier: dokumen panitia memuat dua ejaan host (nextit.co.id dan next-it.co.id). Coba keduanya dengan curl -H "X-API-Key: <key>" https://<host>/kafe/harga-bahan dan pakai yang menjawab.

4. Cara memasang APK

Tidak ada APK pada pengumpulan ini, sehingga folder /apk tidak ada. Fitur Pelanggan hanya tersedia sebagai REST API (http://IP-SERVER:8000/api) dan dapat diuji dengan curl/Postman; daftar endpoint dan contoh perintah ada di docs/api.md.

5. Akun uji
Peran	Login	Password
Manajer (web)	username manajer	password
Kasir (web)	username kasir	password
Pelanggan (API saja)	nomor HP 081200000001	Pelanggan#2026

Web: http://127.0.0.1:8000/login. Kasir dan Manajer login dengan username, bukan nomor HP.

6. Letak berkas
Migrasi: database/migrations/2026_11_01_000001_create_core_tables.php
Impor data awal CSV: app/Console/Commands/ImportDataAwal.php (perintah php artisan import:awal); CSV di database/data/awal/
Seeder: database/seeders/ (MasterKategoriSeeder, AkunSeeder, DemoSeeder); data kategori di database/data/master/
Seeder data demo: database/seeders/DemoSeeder.php, dijalankan dengan php artisan db:seed --class=DemoSeeder setelah import:awal. Bahan yang disiapkan: Susu UHT = 0,3 liter (300 ml), dibaca dari database/data/seed/seed_stok_demo.csv. Seeder hanya mengatur stok (bukan menambah), sehingga aman dijalankan ulang dan tidak membuat pesanan apa pun.
Logika pesanan/stok: app/Services/OrderService.php · Supplier: app/Services/SupplierService.php
Konversi satuan & normalisasi teks: app/Support/Unit.php, app/Support/Text.php
Web: app/Http/Controllers/Web/*, resources/views/* · API: app/Http/Controllers/Api/*, routes/api.php
Hak akses: app/Http/Middleware/RoleMiddleware.php (web), ApiAuthenticate.php (API)
ERD: docs/erd.md · UML class diagram: docs/uml.md (diagram Mermaid, tampil di GitHub/GitLab)
7. Keputusan saya ("Anda tentukan sendiri")
Format nomor HP: spasi/strip/titik dibuang, +62/62 diubah ke 0; hanya angka, diawali 08, 10–13 digit, dan unik. Huruf atau kurang dari 10 digit ditolak.
Satuan dasar: kg → g (×1000), liter → ml (×1000). Stok dikonversi dan harga per satuan dibagi 1000 (Rp180.000/kg → Rp180/g). Stok ditampilkan dalam satuan dasar (0,3 liter = 300 ml).
Data awal yang belum rapi: nama bahan ganda (beda huruf/spasi) dilewati; baris dengan satuan, angka, atau kategori tidak valid dilewati; semuanya dilaporkan di terminal. Batas minimum awal setiap bahan = 0. Impor berjalan dalam satu transaksi.
Pencocokan nama bahan di resep: sama persis setelah huruf kecil dan trim; jika tidak, dicari yang paling mirip dengan jarak Levenshtein ≤ max(1, panjang nama ÷ 10), dan hanya diterima bila ada satu kandidat terdekat. "Biji kopi arabica" → "Biji kopi arabika". "Susu oat" (jarak 2 dari "Susu UHT") dan "Sirup vanila" tidak terdaftar sehingga tidak diimpor.
Penyimpanan harga transaksi: order_items.harga dan orders.subtotal/service/pajak/total disimpan saat pesanan dibuat, jadi struk dan laporan tidak berubah saat harga menu diubah.
Pembulatan biaya: service dan pajak dibulatkan ke rupiah terdekat.
Menu "Habis": dihitung otomatis dari stok dibanding takaran 1 porsi (status turunan, tidak disimpan, sehingga selalu konsisten).
Pembatalan: stok yang kembali diambil dari catatan pemakaian saat pesanan dibuat (order_usages), bukan dihitung ulang dari resep.
Laporan: default hanya pesanan berstatus Selesai; ada opsi "Semua kecuali batal". HPP di laporan = HPP menu saat ini × jumlah terjual.
Password sementara reset: Senja + 4 angka acak, must_change_password = true. Selama belum diganti, API menjawab 403 MUST_CHANGE_PASSWORD.
Pesanan milik orang lain di API: dijawab 404.
8. Lembar self-check

Klaim diisi sesuai kondisi kode saat ini. Butir yang bergantung pada fitur yang tidak ada ditulis Tidak.

No	Butir	Klaim	Langkah uji singkat
1	Kelola bahan, menu (nonaktif), resep	Ya	Manajer → Bahan: tambah nama ganda "SUSU uht " ditolak. Menu & resep: buat menu, tambah 2 bahan, nonaktifkan
2	Stok masuk, minimum, menipis	Ya	Bahan → catat stok masuk; atur minimum; badge Menipis dan Dashboard ikut berubah
3	Pesanan multi item, stok terpotong	Tidak	Rute "buat pesanan" untuk Kasir di web belum terdaftar (bagian 9). Lewat API Pelanggan: POST /api/pesanan memotong stok
4	Ditolak bila stok kurang (gabungan)	Tidak	Logika sudah ada di OrderService::buat, tetapi belum bisa diuji dari web Kasir. Via API: dengan Susu UHT 300 ml, 2 Latte + 1 Cappuccino (butuh 420 ml) → 422 + daftar kekurangan
5	Menu otomatis Habis	Ya	Setelah seeder demo (Susu UHT 300 ml), menu bersusu berstatus Habis di Daftar menu bila susu < takaran 1 porsi; atau habiskan bahan lain
6	Status berjenjang, batal	Ya	Kasir → Pesanan: Baru→Diproses→Selesai; loncat ditolak; Batalkan saat Baru → stok kembali. Manajer membuka /kasir/pesanan → 403
7	Struk & harga beku	Tidak	Perhitungan 100.000 → 5.000 → 10.500 → 115.500 ada di OrderService::hitung, tetapi alur membuat pesanan di web Kasir belum bisa diuji
8	HPP & margin	Ya	Manajer → Menu & resep
9	Laporan & hak akses	Ya	Kasir buka /manajer/laporan → 403; Manajer buka /kasir/pesanan → 403; laporan di Manajer → Laporan
10	Data awal CSV	Ya	php artisan import:awal → lihat laporan; cek satuan (g/ml), resep Flat White memakai arabika, tanpa Susu oat/Sirup vanila, batas minimum 0
11	Integrasi Supplier + fallback	Ya	Tombol "Perbarui harga dari Supplier"; ubah API key/URL jadi salah → sistem tetap jalan + tanggal harga terakhir
12	Akun pelanggan (APK)	Tidak	APK tidak dibuat. Endpoint sudah siap (docs/api.md)
13	Pelanggan memesan (APK)	Tidak	APK tidak dibuat. Endpoint POST /api/pesanan; pesanan Baru kedua → 409
14	Pelanggan memantau status/struk (APK)	Tidak	APK tidak dibuat. Endpoint GET /api/pesanan/{id}; milik orang lain → 404

Fitur opsional dikerjakan: O4 (laporan jam ramai di halaman Laporan). O1, O2, O3, O5 belum.

9. Belum selesai / keterbatasan
APK Android tidak dibuat; hanya REST API untuk Pelanggan yang tersedia. Butir 12–14 tidak diklaim, dan folder /apk tidak ada.
Pembuatan pesanan oleh Kasir di web belum tersambung: KasirController sudah memiliki create()/store() dan view pesanan-form, tetapi rutenya belum terdaftar di routes/web.php. Karena itu butir 3, 4, dan 7 tidak diklaim.
DatabaseSeeder memanggil CsvSeeder (pengimpor CSV lama dari folder database/csv/). Seeder itu tidak mencocokkan nama bahan salah ketik, dan mencatat baris stock_ins demo yang bisa berulang bila dijalankan ulang. Karena itu langkah di bagian 3 memakai seeder per kelas, bukan db:seed polos.
Folder docs/ berisi ERD dan UML dalam format Mermaid (.md), belum berupa gambar.

10. Referensi dan Bantuan
Dokumen soal UKK RPL 2026/2027 (Soal 3 Varian C: Kafe) untuk aturan bisnis, data awal, layanan Supplier, self-check, dan format README.
Dokumentasi resmi Laravel 11 dan PHP 8.2 untuk migrasi, Eloquent, middleware, service (`OrderService`, `SupplierService`), helper (`Unit`, `Text`), dan command `ImportDataAwal`.
Catatan endpoint dan diagram di `docs/api.md`, `docs/erd.md`, dan `docs/uml.md`.
Asisten AI digunakan untuk membantu draf awal kode, pengecekan alur, dan merapikan dokumentasi. Bagian konfigurasi, alur data, pengisian self-check, serta penyesuaian/pengecekan bagian yang belum selesai diperiksa dan disesuaikan sendiri agar sesuai dengan kondisi kode.