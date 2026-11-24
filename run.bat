@echo off
REM host 0.0.0.0 supaya HP (APK) di WiFi yang sama bisa menjangkau server: http://IP-LAPTOP:8000
C:\xampp\php\php.exe artisan serve --host=0.0.0.0 --port=8000
