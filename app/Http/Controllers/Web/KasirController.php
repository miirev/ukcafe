<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KasirController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $r)
    {
        $status = $r->query('status', 'Aktif');
        $q = Order::with('items')->latest('id');
        match ($status) {
            'Aktif' => $q->whereIn('status', ['Baru', 'Diproses']),
            'Semua' => null,
            default => $q->where('status', $status),
        };

        return view('kasir.pesanan-index', [
            'orders' => $q->limit(100)->get(), 'status' => $status,
            'hitung' => Order::selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    private function menuPesan()
    {
        return Menu::with(['category', 'recipes.ingredient'])->where('aktif', true)->orderBy('category_id')->orderBy('nama')->get();
    }

    public function create()
    {
        return view('kasir.pesanan-form', ['menus' => $this->menuPesan()]);
    }

    public function store(Request $r)
    {
        $items = collect($r->input('items', []))
            ->map(fn ($qty, $id) => ['menu_id' => (int) $id, 'qty' => (int) $qty])
            ->filter(fn ($i) => $i['qty'] > 0)->values()->all();
        if (! $items) {
            throw ValidationException::withMessages(['items' => 'Pilih minimal satu menu.']);
        }

        $order = $this->orders->buat([
            'meja' => $r->input('meja'), 'metode_bayar' => $r->input('metode_bayar'),
            'catatan' => $r->input('catatan'), 'nama_pelanggan' => $r->input('nama_pelanggan'), 'items' => $items,
        ], $r->user());

        return redirect()->route('kasir.pesanan.show', $order)->with('success', "Pesanan {$order->nomor} dibuat. Stok bahan sudah terpotong.");
    }

    public function show(Order $order)
    {
        return view('kasir.struk', ['order' => $order->load('items', 'pelanggan')]);
    }

    public function status(Request $r, Order $order)
    {
        $d = $r->validate(['status' => 'required|in:Baru,Diproses,Selesai']);
        $this->orders->ubahStatus($order->id, $d['status']);

        return back()->with('success', "Status {$order->nomor} menjadi {$d['status']}.");
    }

    public function batal(Order $order)
    {
        $this->orders->batalkan($order->id);

        return back()->with('success', "Pesanan {$order->nomor} dibatalkan, stok bahan dikembalikan.");
    }

    public function menu()
    {
        return view('kasir.menu', ['menus' => $this->menuPesan()]);
    }

    public function pelanggan(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $list = User::where('role', 'pelanggan')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('phone', 'like', "%$q%")->orWhere('name', 'like', "%$q%")))
            ->orderBy('name')->limit(100)->get();

        return view('kasir.pelanggan', ['list' => $list, 'q' => $q]);
    }

    public function resetPassword(User $user)
    {
        abort_unless($user->role === 'pelanggan', 404);
        $sementara = 'Senja'.random_int(1000, 9999);
        $user->forceFill(['password' => $sementara, 'must_change_password' => true, 'api_token' => null])->save();

        return back()->with('success', "Password sementara untuk {$user->name} ({$user->phone}): $sementara — sampaikan ke pelanggan; ia wajib menggantinya saat login.");
    }
}
