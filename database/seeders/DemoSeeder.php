<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Support\Text;
use App\Support\Unit;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $h = fopen(database_path('data/seed/seed_stok_demo.csv'), 'r');
        fgetcsv($h, 0, ',', '"', '\\');
        while (($c = fgetcsv($h, 0, ',', '"', '\\')) !== false) {
            if (count($c) < 3) {
                continue;
            }
            [$nama, $jumlah, $satuan] = array_map('trim', $c);
            $b = Ingredient::where('nama_key', Text::key($nama))->first();
            $n = Unit::num($jumlah);
            $f = Unit::factor($satuan);
            if (! $b || $n === null || $f === null || Unit::base($satuan) !== $b->satuan) {
                $this->command?->warn("Seed dilewati: $nama $jumlah $satuan (bahan belum diimpor / satuan tidak sesuai)");

                continue;
            }
            $b->update(['stok' => round($n * $f, 3)]);
            $this->command?->info("Stok {$b->nama} diset ke ".angka($b->stok)." {$b->satuan}");
        }
        fclose($h);
    }
}
