<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $r)
    {
        $list = Order::with('items')->where('user_id', $r->user()->id)->latest('id')->limit(50)->get();

        return response()->json(['data' => $list->map(fn ($o) => OrderService::presentasi($o))->values()]);
    }

    public function store(Request $r)
    {
        $user = $r->user();
        $o = $this->orders->buat($r->only(['meja', 'metode_bayar', 'catatan', 'items']), $user, $user);

        return response()->json(['message' => 'Pesanan berhasil dibuat.', 'data' => OrderService::presentasi($o)], 201);
    }

    public function show(Request $r, int $id)
    {
        $o = Order::with('items')->where('id', $id)->where('user_id', $r->user()->id)->first();
        if (! $o) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        return response()->json(['data' => OrderService::presentasi($o)]);
    }

    public function batal()
    {
        return response()->json(['message' => 'Pelanggan tidak dapat membatalkan pesanan. Hubungi kasir.'], 403);
    }
}
