<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Services\SupplierService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(Request $r)
    {
        app(SupplierService::class)->sinkronBerkala();

        $r->validate(['dari' => 'nullable|date', 'sampai' => 'nullable|date', 'status' => 'nullable|in:Selesai,Semua']);
        $dari = Carbon::parse($r->query('dari', today()->toDateString()))->startOfDay();
        $sampai = Carbon::parse($r->query('sampai', today()->toDateString()))->endOfDay();
        if ($sampai->lt($dari)) {
            [$dari, $sampai] = [$sampai->copy()->startOfDay(), $dari->copy()->endOfDay()];
        }
        $status = $r->query('status', 'Selesai');

        $filter = fn ($q) => $status === 'Selesai' ? $q->where('orders.status', 'Selesai') : $q->where('orders.status', '!=', 'Dibatalkan');

        $baris = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$dari, $sampai])->tap($filter)
            ->selectRaw('order_items.menu_id, SUM(order_items.qty) AS terjual, SUM(order_items.subtotal) AS penjualan')
            ->groupBy('order_items.menu_id')->get()->keyBy('menu_id');

        $menus = Menu::with(['category', 'recipes.ingredient'])->get()->keyBy('id');
        $rincian = $baris->map(function ($b) use ($menus) {
            $m = $menus[$b->menu_id];
            $hpp = $m->hpp() * $b->terjual;

            return (object) [
                'nama' => $m->nama, 'terjual' => (int) $b->terjual, 'penjualan' => (int) $b->penjualan,
                'hpp' => $hpp, 'laba' => $b->penjualan - $hpp,
                'margin' => $b->penjualan > 0 ? ($b->penjualan - $hpp) / $b->penjualan * 100 : 0,
            ];
        })->sortByDesc('penjualan')->values();

        $ord = Order::whereBetween('created_at', [$dari, $sampai])->tap(fn ($q) => $status === 'Selesai' ? $q->where('status', 'Selesai') : $q->where('status', '!=', 'Dibatalkan'));
        $ringkas = (clone $ord)->selectRaw('COUNT(*) n, COALESCE(SUM(subtotal),0) subtotal, COALESCE(SUM(service),0) service, COALESCE(SUM(pajak),0) pajak, COALESCE(SUM(total),0) total')->first();

        $perJam = (clone $ord)->selectRaw('HOUR(created_at) jam, COUNT(*) n')->groupBy('jam')->orderBy('jam')->pluck('n', 'jam');

        $data = [
            'dari' => $dari, 'sampai' => $sampai, 'status' => $status, 'rincian' => $rincian,
            'ringkas' => $ringkas, 'perJam' => $perJam,
            'totalPenjualan' => $rincian->sum('penjualan'), 'totalHpp' => $rincian->sum('hpp'),
            'menipis' => Ingredient::menipis()->orderBy('nama')->get(),
            'marginMenu' => $menus->sortByDesc(fn ($m) => $m->marginPersen())->values(),
        ];

        if ($r->boolean('ekspor')) {
            return $this->ekspor($data);
        }

        return view('manajer.laporan', $data);
    }

    private function ekspor(array $d)
    {
        $nama = 'laporan-'.$d['dari']->format('Ymd').'-'.$d['sampai']->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($d) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['Menu', 'Terjual', 'Penjualan', 'HPP total', 'Laba kotor', 'Margin %'], ',', '"', '\\');
            foreach ($d['rincian'] as $x) {
                fputcsv($o, [$x->nama, $x->terjual, $x->penjualan, round($x->hpp), round($x->laba), round($x->margin, 1)], ',', '"', '\\');
            }
            fclose($o);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function sinkron()
    {
        $h = app(SupplierService::class)->sinkron();

        return back()->with($h['ok'] ? 'success' : 'error', $h['pesan'].($h['ok'] ? '' : ' Harga terakhir yang tersimpan tetap dipakai.'));
    }
}
