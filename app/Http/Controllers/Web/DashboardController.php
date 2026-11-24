<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\Order;
use App\Services\SupplierService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        app(SupplierService::class)->sinkronBerkala();

        $selesai = Order::where('status', 'Selesai')->whereDate('created_at', today());
        $jumlah = (clone $selesai)->count();
        $penjualan = (int) (clone $selesai)->sum('subtotal');

        $perJam = (clone $selesai)->selectRaw('HOUR(created_at) as jam, SUM(subtotal) as nilai')
            ->groupBy('jam')->orderBy('jam')->pluck('nilai', 'jam');

        return view('manajer.dashboard', [
            'penjualan' => $penjualan,
            'jumlah' => $jumlah,
            'rata' => $jumlah ? intdiv($penjualan, $jumlah) : 0,
            'baru' => Order::where('status', 'Baru')->count(),
            'diproses' => Order::where('status', 'Diproses')->count(),
            'perJam' => $perJam,
            'menipis' => Ingredient::menipis()->orderBy('nama')->get(),
        ]);
    }
}
