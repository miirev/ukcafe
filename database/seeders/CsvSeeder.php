<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CsvSeeder extends Seeder
{
    public function run(): void
    {
        $faktor = [
            'g' => 1, 'ml' => 1, 'pcs' => 1,
            'kg' => 1000, 'l' => 1000, 'liter' => 1000,
        ];
        $satuanDasar = ['kg' => 'g', 'l' => 'ml', 'liter' => 'ml'];

        $pathKategori = database_path('csv/Varian_C_Kafe/master_kategori_menu.csv');
        if (($handle = fopen($pathKategori, 'r')) !== FALSE) {
            fgetcsv($handle, 1000, ',');
            while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
                DB::table('categories')->insertOrIgnore([
                    'kode' => $data[0],
                    'nama' => trim($data[1]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            fclose($handle);
        }

        $pathBahan = database_path('csv/Varian_C_Kafe/bahan.csv');
        if (($handle = fopen($pathBahan, 'r')) !== FALSE) {
            fgetcsv($handle, 1000, ',');
            while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
                $unit = strtolower(trim($data[3]));
                if (!isset($faktor[$unit])) {
                    continue;
                }
                $satuan = isset($satuanDasar[$unit]) ? $satuanDasar[$unit] : $unit;

                DB::table('ingredients')->insertOrIgnore([
                    'kode' => $data[0],
                    'nama' => trim($data[1]),
                    'nama_key' => strtolower(trim($data[1])),
                    'satuan' => $satuan,
                    'stok' => (float) $data[2] * $faktor[$unit],
                    'harga_per_satuan' => (float) $data[4] / $faktor[$unit],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            fclose($handle);
        }

        $pathMenu = database_path('csv/Varian_C_Kafe/menu.csv');
        if (($handle = fopen($pathMenu, 'r')) !== FALSE) {
            fgetcsv($handle, 1000, ',');
            while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
                $kategori = DB::table('categories')->where('nama', trim($data[2]))->first();
                if ($kategori == null) {
                    $kategori = DB::table('categories')->where('kode', trim($data[2]))->first();
                }
                if ($kategori == null) {
                    continue;
                }

                DB::table('menus')->insertOrIgnore([
                    'kode' => $data[0],
                    'nama' => trim($data[1]),
                    'category_id' => $kategori->id,
                    'harga_jual' => (int) $data[3],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            fclose($handle);
        }

        $pathResep = database_path('csv/Varian_C_Kafe/resep.csv');
        if (($handle = fopen($pathResep, 'r')) !== FALSE) {
            fgetcsv($handle, 1000, ',');
            while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
                $menu = DB::table('menus')->where('kode', trim($data[0]))->first();
                $bahan = DB::table('ingredients')->where('nama_key', strtolower(trim($data[1])))->first();
                if ($menu == null || $bahan == null) {
                    continue;
                }
                $unit = strtolower(trim($data[3]));
                if (!isset($faktor[$unit])) {
                    continue;
                }

                DB::table('recipes')->insertOrIgnore([
                    'menu_id' => $menu->id,
                    'ingredient_id' => $bahan->id,
                    'takaran' => (float) $data[2] * $faktor[$unit],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            fclose($handle);
        }

        $user = DB::table('users')->where('role', 'manajer')->first();
        if ($user == null) {
            $user = DB::table('users')->first();
        }

        $pathStokDemo = database_path('csv/Varian_C_Kafe/seed_stok_demo.csv');
        if ($user != null && ($handle = fopen($pathStokDemo, 'r')) !== FALSE) {
            fgetcsv($handle, 1000, ',');
            while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
                $bahan = DB::table('ingredients')->where('nama_key', strtolower(trim($data[0])))->first();
                if ($bahan == null) {
                    continue;
                }
                $unit = strtolower(trim($data[2]));
                if (!isset($faktor[$unit])) {
                    continue;
                }
                $jumlah = (float) $data[1] * $faktor[$unit];

                DB::table('stock_ins')->insertOrIgnore([
                    'ingredient_id' => $bahan->id,
                    'tanggal' => date('Y-m-d'),
                    'jumlah' => $jumlah,
                    'total_biaya' => (int) round($jumlah * (float) $bahan->harga_per_satuan),
                    'user_id' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            fclose($handle);
        }
    }
}