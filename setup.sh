#!/usr/bin/env bash
# Linux / macOS (XAMPP Linux: ganti php/mysql ke /opt/lampp/bin/...)
set -e
mysql -u root -e "CREATE DATABASE IF NOT EXISTS ukcafe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
composer install
php artisan migrate --force
php artisan db:seed --force
php artisan import:awal
php artisan db:seed --class=DemoSeeder --force
echo "Selesai. Jalankan: php artisan serve --host=0.0.0.0 --port=8000"
