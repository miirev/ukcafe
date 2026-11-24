<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Setting;
use App\Support\Text;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;
class SupplierService
{
    /** @return array{ok:bool,pesan:string,diperbarui:?string,jumlah:int} */
    public function sinkron(): array
    {
        $url = config('supplier.url');
        $key = config('supplier.api_key');
        $gagal = fn (string $p) => $this->catat(false, $p, null, 0);

        if ($url === '') {
            return $gagal('Alamat layanan Supplier belum diisi di .env.');
        }

        try {
            $res = Http::timeout(config('supplier.timeout'))->acceptJson()
                ->withHeaders(['X-API-Key' => (string) $key, 'X-APIKey' => (string) $key])
                ->get($url.'/harga-bahan');
        } catch (Throwable $e) {
            return $gagal('Layanan Supplier tidak dapat dihubungi.');
        }

        if ($res->status() === 401) {
            return $gagal('API key ditolak layanan Supplier (401).');
        }
        if (! $res->successful()) {
            return $gagal('Layanan Supplier menjawab status '.$res->status().'.');
        }

        $json = $res->json();
        if (! is_array($json) || ! is_array($json['data'] ?? null)) {
            return $gagal('Format jawaban layanan Supplier tidak dikenali.');
        }

        $tanggal = $this->tanggalValid($json['diperbarui'] ?? null) ?? now()->toDateString();
        $perKode = Ingredient::whereNotNull('kode')->get()->keyBy('kode');
        $perNama = Ingredient::all()->keyBy('nama_key');
        $n = 0;

        foreach ($json['data'] as $row) {
            $harga = $row['harga_per_satuan'] ?? null;
            if (! is_numeric($harga) || $harga < 0) {
                continue;
            }
            $b = $perKode->get($row['kode'] ?? '') ?? $perNama->get(Text::key($row['nama'] ?? ''));
            if (! $b) {
                continue;
            }
            if (isset($row['satuan_dasar']) && $row['satuan_dasar'] !== $b->satuan) {
                continue; 
            }
            $b->update(['harga_per_satuan' => $harga, 'harga_diperbarui' => $tanggal]);
            $n++;
        }

        return $this->catat(true, "Harga $n bahan diperbarui dari Supplier.", $tanggal, $n);
    }

    public function sinkronBerkala(): void
    {
        Cache::remember('supplier_coba_terakhir', config('supplier.throttle'), function () {
            $this->sinkron();

            return true;
        });
    }

    public static function status(): array
    {
        $tgl = Ingredient::max('harga_diperbarui');

        return [
            'ok' => Setting::ambil('supplier_ok') === '1',
            'pesan' => Setting::ambil('supplier_pesan', 'Belum pernah sinkron dengan Supplier.'),
            'tanggal_harga' => $tgl,  
        ];
    }

    private function catat(bool $ok, string $pesan, ?string $tgl, int $n): array
    {
        Setting::simpan('supplier_ok', $ok ? '1' : '0');
        Setting::simpan('supplier_pesan', $pesan);

        return ['ok' => $ok, 'pesan' => $pesan, 'diperbarui' => $tgl, 'jumlah' => $n];
    }

    private function tanggalValid($v): ?string
    {
        return (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) ? $v : null;
    }
}
