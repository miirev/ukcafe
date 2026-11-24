<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Recipe;
use App\Support\Text;
use App\Support\Unit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportDataAwal extends Command
{
    protected $signature = 'import:awal {--dir= : folder berisi bahan.csv, menu.csv, resep.csv}';

    protected $description = 'Impor data awal CSV klien (bahan, menu, resep)';

    private array $laporan = [];

    public function handle(): int
    {
        $dir = rtrim($this->option('dir') ?: database_path('data/awal'), '/\\');
        foreach (['bahan', 'menu', 'resep'] as $f) {
            if (! is_file("$dir/$f.csv")) {
                $this->error("Berkas $dir/$f.csv tidak ditemukan.");

                return self::FAILURE;
            }
        }

        DB::transaction(function () use ($dir) {
            $this->impBahan($this->baca("$dir/bahan.csv"));
            $this->impMenu($this->baca("$dir/menu.csv"));
            $this->impResep($this->baca("$dir/resep.csv"));
        });

        foreach ($this->laporan as $berkas => $r) {
            $this->info(sprintf('%s.csv: %d diimpor, %d dilewati', $berkas, $r['ok'], count($r['lewat'])));
            foreach ($r['lewat'] as $l) {
                $this->line("   - baris {$l[0]}: {$l[1]}");
            }
            foreach ($r['info'] ?? [] as $l) {
                $this->line("   * $l");
            }
        }

        return self::SUCCESS;
    }

    private function baca(string $file): array
    {
        $h = fopen($file, 'r');
        $rows = [];
        $head = null;
        $no = 0;
        while (($c = fgetcsv($h, 0, ',', '"', '\\')) !== false) {
            $no++;
            if ($no === 1) {
                $c[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $c[0]);
                $head = array_map(fn ($x) => Text::key($x), $c);

                continue;
            }
            if ($c === [null] || count(array_filter($c, fn ($x) => trim((string) $x) !== '')) === 0) {
                continue;
            }
            $c = array_pad($c, count($head), '');
            $rows[] = ['no' => $no, 'd' => array_combine($head, array_slice(array_map(fn ($x) => trim((string) $x), $c), 0, count($head)))];
        }
        fclose($h);

        return $rows;
    }

    private function lewat(string $berkas, int $no, string $alasan): void
    {
        $this->laporan[$berkas]['lewat'][] = [$no, $alasan];
    }

    private function impBahan(array $rows): void
    {
        $this->laporan['bahan'] = ['ok' => 0, 'lewat' => []];
        foreach ($rows as ['no' => $no, 'd' => $d]) {
            $nama = $d['nama_bahan'] ?? '';
            if ($nama === '') {
                $this->lewat('bahan', $no, 'nama bahan kosong');

                continue;
            }
            $key = Text::key($nama);
            if (Ingredient::where('nama_key', $key)->exists()) {
                $this->lewat('bahan', $no, "bahan \"$nama\" sudah ada / ganda");

                continue;
            }
            $f = Unit::factor($d['satuan'] ?? '');
            $stok = Unit::num($d['stok_awal'] ?? '');
            $harga = Unit::num($d['harga_per_satuan'] ?? '');
            if ($f === null) {
                $this->lewat('bahan', $no, "satuan \"{$d['satuan']}\" tidak dikenal");

                continue;
            }
            if ($stok === null || $stok < 0 || $harga === null || $harga < 0) {
                $this->lewat('bahan', $no, "stok/harga tidak valid untuk \"$nama\"");

                continue;
            }
            $kode = $d['kode'] ?? '';
            Ingredient::create([
                'kode' => ($kode !== '' && ! Ingredient::where('kode', $kode)->exists()) ? $kode : null,
                'nama' => $nama,
                'satuan' => Unit::base($d['satuan']),
                'stok' => round($stok * $f, 3),               
                'stok_minimum' => 0,                         
                'harga_per_satuan' => round($harga / $f, 4),    
            ]);
            $this->laporan['bahan']['ok']++;
        }
    }

    private function impMenu(array $rows): void
    {
        $this->laporan['menu'] = ['ok' => 0, 'lewat' => []];
        $kategori = Category::all()->keyBy(fn ($c) => Text::key($c->nama));
        foreach ($rows as ['no' => $no, 'd' => $d]) {
            $nama = $d['nama_menu'] ?? '';
            $harga = Unit::num($d['harga_jual'] ?? '');
            if ($nama === '') {
                $this->lewat('menu', $no, 'nama menu kosong');

                continue;
            }
            if ($harga === null || $harga < 0 || floor($harga) != $harga) {
                $this->lewat('menu', $no, "harga jual tidak valid untuk \"$nama\"");

                continue;
            }
            $kat = $kategori->get(Text::key($d['kategori'] ?? ''));
            if (! $kat) {
                $this->lewat('menu', $no, "kategori \"{$d['kategori']}\" tidak ada di master kategori");

                continue;
            }
            $kode = $d['kode'] ?? '';
            if (($kode !== '' && Menu::where('kode', $kode)->exists()) || Menu::whereRaw('LOWER(TRIM(nama)) = ?', [Text::key($nama)])->exists()) {
                $this->lewat('menu', $no, "menu \"$nama\" sudah ada / ganda");

                continue;
            }
            Menu::create(['kode' => $kode ?: null, 'nama' => $nama, 'category_id' => $kat->id, 'harga_jual' => (int) $harga, 'aktif' => true]);
            $this->laporan['menu']['ok']++;
        }
    }

    private function impResep(array $rows): void
    {
        $this->laporan['resep'] = ['ok' => 0, 'lewat' => [], 'info' => []];
        $bahan = Ingredient::all()->keyBy('nama_key');
        $menus = Menu::all()->keyBy('kode');
        foreach ($rows as ['no' => $no, 'd' => $d]) {
            $menu = $menus->get($d['kode_menu'] ?? '');
            if (! $menu) {
                $this->lewat('resep', $no, "menu \"{$d['kode_menu']}\" tidak ada");

                continue;
            }
            [$ing, $metode] = $this->cocokkan($d['nama_bahan'] ?? '', $bahan);
            if (! $ing) {
                $this->lewat('resep', $no, "bahan \"{$d['nama_bahan']}\" tidak terdaftar di bahan.csv (tidak diimpor)");

                continue;
            }
            $takaran = Unit::num($d['takaran'] ?? '');
            $f = Unit::factor($d['satuan'] ?? '');
            if ($takaran === null || $takaran <= 0 || $f === null) {
                $this->lewat('resep', $no, "takaran/satuan tidak valid untuk \"{$d['nama_bahan']}\"");

                continue;
            }
            if (Unit::base($d['satuan']) !== $ing->satuan) {
                $this->lewat('resep', $no, "satuan {$d['satuan']} tidak sebanding dengan satuan dasar {$ing->satuan} milik {$ing->nama}");

                continue;
            }
            if (Recipe::where('menu_id', $menu->id)->where('ingredient_id', $ing->id)->exists()) {
                $this->lewat('resep', $no, "bahan {$ing->nama} sudah ada di resep {$menu->nama} (ganda)");

                continue;
            }
            Recipe::create(['menu_id' => $menu->id, 'ingredient_id' => $ing->id, 'takaran' => round($takaran * $f, 3)]);
            $this->laporan['resep']['ok']++;
            if ($metode === 'mirip') {
                $this->laporan['resep']['info'][] = "baris $no: \"{$d['nama_bahan']}\" dicocokkan ke \"{$ing->nama}\"";
            }
        }
    }

    /**
     * Pencocokan nama bahan di resep:
     *  1) sama persis setelah lower+trim; 2) mirip: jarak Levenshtein <= max(1, panjang/10)
     *  dan HANYA satu kandidat terdekat (bila seri => dianggap tidak dikenal, lebih aman).
     *  Contoh: "Biji kopi arabica" -> "Biji kopi arabika" (jarak 1); "Susu oat" vs "Susu UHT"
     *  berjarak 2 > batas 1 sehingga ditolak.
     *
     * @return array{0:?Ingredient,1:string}
     */
    private function cocokkan(string $nama, $bahan): array
    {
        $key = Text::key($nama);
        if ($key === '') {
            return [null, 'kosong'];
        }
        if ($bahan->has($key)) {
            return [$bahan[$key], 'sama'];
        }
        $batas = max(1, intdiv(strlen($key), 10));
        $terbaik = null;
        $jarakMin = PHP_INT_MAX;
        $seri = 0;
        foreach ($bahan as $k => $ing) {
            $j = levenshtein($key, $k);
            if ($j < $jarakMin) {
                [$jarakMin, $terbaik, $seri] = [$j, $ing, 1];
            } elseif ($j === $jarakMin) {
                $seri++;
            }
        }

        return ($jarakMin <= $batas && $seri === 1) ? [$terbaik, 'mirip'] : [null, 'tidak ada'];
    }
}
