<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class MasterKategoriSeeder extends Seeder
{
    public function run(): void
    {
        $h = fopen(database_path('data/master/master_kategori_menu.csv'), 'r');
        fgetcsv($h, 0, ',', '"', '\\'); 
        while (($c = fgetcsv($h, 0, ',', '"', '\\')) !== false) {
            if (count($c) >= 2 && trim($c[1]) !== '') {
                Category::updateOrCreate(['nama' => trim($c[1])], ['kode' => trim($c[0])]);
            }
        }
        fclose($h);
    }
}
