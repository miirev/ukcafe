<?php

use App\Services\SupplierService;
use Illuminate\Support\Facades\Artisan;

Artisan::command('supplier:sync', function () {
    $r = (new SupplierService)->sinkron();
    $this->{$r['ok'] ? 'info' : 'warn'}($r['pesan']);
})->purpose('Perbarui harga bahan dari layanan Supplier');
