<?php

// Layanan Supplier (harga bahan). Nilai diisi dari .env, tidak ditulis di kode.
return [
    'url' => rtrim((string) env('LAYANAN_URL', ''), '/'),
    'api_key' => env('LAYANAN_API_KEY', ''),
    'timeout' => (int) env('LAYANAN_TIMEOUT', 5),
    // jeda minimal (detik) antar percobaan sinkron otomatis saat halaman manajer dibuka
    'throttle' => (int) env('LAYANAN_THROTTLE', 60),
];
