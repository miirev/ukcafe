@echo off
REM Setup otomatis untuk Windows + XAMPP (MySQL XAMPP harus sudah di-Start)
set PHP=C:\xampp\php\php.exe
set MYSQL=C:\xampp\mysql\bin\mysql.exe

echo [1/6] Membuat database ukcafe...
"%MYSQL%" -u root -e "CREATE DATABASE IF NOT EXISTS ukcafe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" || goto :err

echo [2/6] Install dependensi (butuh Composer + internet)...
call composer install || goto :err

echo [3/6] Migrasi tabel...
"%PHP%" artisan migrate --force || goto :err

echo [4/6] Seeder master (kategori) + akun uji...
"%PHP%" artisan db:seed --force || goto :err

echo [5/6] Impor data awal CSV (bahan, menu, resep)...
"%PHP%" artisan import:awal || goto :err

echo [6/6] Seeder data demo (Susu UHT = 300 ml)...
"%PHP%" artisan db:seed --class=DemoSeeder --force || goto :err

echo.
echo SELESAI. Jalankan run.bat lalu buka http://localhost:8000
pause
exit /b 0
:err
echo.
echo GAGAL pada langkah di atas. Baca pesan error, perbaiki, lalu jalankan ulang setup.bat
pause
exit /b 1
