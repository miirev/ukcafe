<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderUsage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderService
{
    public static function hitung(int $subtotal): array
    {
        $service = intdiv($subtotal * 5 + 50, 100);
        $pajak = intdiv(($subtotal + $service) * 10 + 50, 100);

        return ['subtotal' => $subtotal, 'service' => $service, 'pajak' => $pajak, 'total' => $subtotal + $service + $pajak];
    }

    public function buat(array $data, User $pembuat, ?User $pelanggan = null): Order
    {
        Validator::make($data, [
            'meja' => 'required|integer|between:1,10',
            'metode_bayar' => 'required|in:Tunai,QRIS',
            'catatan' => 'nullable|string|max:200',
            'nama_pelanggan' => 'nullable|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|integer',
            'items.*.qty' => 'required|integer|min:1|max:99',
        ])->validate();

        $qtyPerMenu = [];
        foreach ($data['items'] as $it) {
            $id = (int) $it['menu_id'];
            $qtyPerMenu[$id] = ($qtyPerMenu[$id] ?? 0) + (int) $it['qty'];
        }

        return DB::transaction(function () use ($data, $pembuat, $pelanggan, $qtyPerMenu) {
            if ($pelanggan) {
                User::whereKey($pelanggan->id)->lockForUpdate()->first();
                if (Order::where('user_id', $pelanggan->id)->where('status', 'Baru')->exists()) {
                    throw new BusinessException('Anda masih punya pesanan berstatus Baru. Tunggu sampai diproses kasir sebelum memesan lagi.', 409);
                }
            }

            $menus = Menu::with('recipes')->whereIn('id', array_keys($qtyPerMenu))->get()->keyBy('id');

            foreach ($qtyPerMenu as $id => $qty) {
                $m = $menus->get($id);
                if (! $m) {
                    throw new BusinessException("Menu dengan id $id tidak ditemukan.", 422);
                }
                if (! $m->aktif) {
                    throw new BusinessException("Menu \"{$m->nama}\" sedang nonaktif dan tidak bisa dipesan.", 422);
                }
                if ($m->recipes->isEmpty()) {
                    throw new BusinessException("Menu \"{$m->nama}\" belum memiliki resep dan tidak bisa dipesan.", 422);
                }
            }

            $butuh = [];
            foreach ($qtyPerMenu as $id => $qty) {
                foreach ($menus[$id]->recipes as $r) {
                    $butuh[$r->ingredient_id] = ($butuh[$r->ingredient_id] ?? 0) + $r->takaran * $qty;
                }
            }

            ksort($butuh); 
            $bahan = Ingredient::whereIn('id', array_keys($butuh))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $kurang = [];
            foreach ($butuh as $iid => $n) {
                $b = $bahan[$iid];
                if ($b->stok + 1e-9 < $n) {
                    $kurang[] = [
                        'bahan' => $b->nama, 'satuan' => $b->satuan,
                        'dibutuhkan' => round($n, 3), 'tersedia' => round($b->stok, 3),
                        'kurang' => round($n - $b->stok, 3),
                    ];
                }
            }
            if ($kurang) {
                $daftar = collect($kurang)->map(fn ($k) => "{$k['bahan']} (butuh ".angka($k['dibutuhkan'])." {$k['satuan']}, tersedia ".angka($k['tersedia']).')')->implode('; ');
                throw new BusinessException("Stok bahan tidak cukup: $daftar", 422, ['kekurangan' => $kurang]);
            }

            foreach ($butuh as $iid => $n) {
                $b = $bahan[$iid];
                $b->stok = round($b->stok - $n, 3);
                $b->save();
            }

            $subtotal = 0;
            foreach ($qtyPerMenu as $id => $qty) {
                $subtotal += $menus[$id]->harga_jual * $qty;
            }
            $biaya = self::hitung($subtotal);

            $order = Order::create([
                'user_id' => $pelanggan?->id,
                'dibuat_oleh' => $pembuat->role === 'kasir' ? $pembuat->id : null,
                'nama_pelanggan' => $pelanggan?->name ?? ($data['nama_pelanggan'] ?? null),
                'meja' => (int) $data['meja'],
                'metode_bayar' => $data['metode_bayar'],
                'catatan' => $data['catatan'] ?? null,
                'status' => 'Baru',
            ] + $biaya);
            $order->update(['nomor' => 'SJ-'.str_pad((string) $order->id, 3, '0', STR_PAD_LEFT)]);

            foreach ($qtyPerMenu as $id => $qty) {
                OrderItem::create([
                    'order_id' => $order->id, 'menu_id' => $id, 'nama_menu' => $menus[$id]->nama,
                    'harga' => $menus[$id]->harga_jual, 'qty' => $qty, 'subtotal' => $menus[$id]->harga_jual * $qty,
                ]);
            }
            foreach ($butuh as $iid => $n) {
                OrderUsage::create(['order_id' => $order->id, 'ingredient_id' => $iid, 'jumlah' => round($n, 3)]);
            }

            return $order->load('items');
        });
    }

    public function ubahStatus(int $orderId, string $ke): Order
    {
        return DB::transaction(function () use ($orderId, $ke) {
            $o = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();
            $next = $o->statusBerikutnya();
            if ($next === null) {
                throw new BusinessException("Pesanan berstatus {$o->status} tidak dapat diubah lagi.", 422);
            }
            if ($ke !== $next) {
                throw new BusinessException("Status tidak boleh loncat: {$o->status} hanya bisa menjadi $next.", 422);
            }
            $o->update(['status' => $ke]);

            return $o;
        });
    }

    public function batalkan(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $o = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();
            if ($o->status !== 'Baru') {
                throw new BusinessException("Pesanan hanya dapat dibatalkan saat berstatus Baru (saat ini: {$o->status}).", 422);
            }
            $usages = $o->usages()->orderBy('ingredient_id')->get();
            $bahan = Ingredient::whereIn('id', $usages->pluck('ingredient_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($usages as $u) {
                $b = $bahan[$u->ingredient_id];
                $b->stok = round($b->stok + $u->jumlah, 3);
                $b->save();
            }
            $o->update(['status' => 'Dibatalkan']);

            return $o;
        });
    }

    public static function presentasi(Order $o): array
    {
        $o->loadMissing('items');

        return [
            'id' => $o->id, 'nomor' => $o->nomor, 'status' => $o->status, 'meja' => $o->meja,
            'metode_bayar' => $o->metode_bayar, 'catatan' => $o->catatan, 'nama_pelanggan' => $o->nama_pelanggan,
            'dibuat' => $o->created_at?->format('Y-m-d H:i:s'),
            'items' => $o->items->map(fn ($i) => [
                'menu_id' => $i->menu_id, 'nama' => $i->nama_menu, 'harga' => $i->harga, 'qty' => $i->qty, 'subtotal' => $i->subtotal,
            ])->values(),
            'subtotal' => $o->subtotal, 'service_5persen' => $o->service, 'pajak_10persen' => $o->pajak, 'total' => $o->total,
        ];
    }
}
