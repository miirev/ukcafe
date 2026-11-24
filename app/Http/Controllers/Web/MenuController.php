<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\OrderItem;
use App\Models\Recipe;
use App\Services\SupplierService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MenuController extends Controller
{
    public function index(Request $r)
    {
        app(SupplierService::class)->sinkronBerkala();

        $menus = Menu::with(['category', 'recipes.ingredient'])->orderBy('kode')->orderBy('nama')->get();
        $dipilih = $menus->firstWhere('id', (int) $r->query('menu')) ?? $menus->first();

        return view('manajer.menu', [
            'menus' => $menus, 'dipilih' => $dipilih,
            'kategori' => Category::orderBy('nama')->get(),
            'bahan' => Ingredient::orderBy('nama')->get(),
            'baru' => $r->boolean('baru'),
        ]);
    }

    private function aturan(): array
    {
        return [
            'nama' => 'required|string|max:100',
            'category_id' => 'required|exists:categories,id',
            'harga_jual' => 'required|integer|min:0|max:100000000',
        ];
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->aturan());
        $m = Menu::create($d + ['aktif' => true]);

        return redirect()->route('manajer.menu', ['menu' => $m->id])->with('success', 'Menu dibuat. Tambahkan resepnya agar bisa dipesan.');
    }

    public function update(Request $r, Menu $menu)
    {
        $menu->update($r->validate($this->aturan()));

        return redirect()->route('manajer.menu', ['menu' => $menu->id])->with('success', 'Menu disimpan. Perubahan harga hanya berlaku untuk pesanan berikutnya.');
    }

    public function toggle(Menu $menu)
    {
        $menu->update(['aktif' => ! $menu->aktif]);

        return back()->with('success', $menu->aktif ? 'Menu diaktifkan kembali.' : 'Menu dinonaktifkan.');
    }

    public function destroy(Menu $menu)
    {
        if (OrderItem::where('menu_id', $menu->id)->exists()) {
            throw new BusinessException('Menu sudah pernah dipesan. Nonaktifkan saja agar riwayat tetap utuh.', 422);
        }
        $menu->delete();

        return redirect()->route('manajer.menu')->with('success', 'Menu dihapus.');
    }

    public function resepTambah(Request $r, Menu $menu)
    {
        $d = $r->validate(['ingredient_id' => 'required|exists:ingredients,id', 'takaran' => 'required|numeric|gt:0|max:99999999']);
        if ($menu->recipes()->where('ingredient_id', $d['ingredient_id'])->exists()) {
            throw ValidationException::withMessages(['ingredient_id' => 'Bahan itu sudah ada di resep. Ubah takarannya saja.']);
        }
        $menu->recipes()->create($d);

        return back()->with('success', 'Bahan ditambahkan ke resep.');
    }

    public function resepUbah(Request $r, Recipe $recipe)
    {
        $d = $r->validate(['takaran' => 'required|numeric|gt:0|max:99999999']);
        $recipe->update($d);

        return back()->with('success', 'Takaran diperbarui.');
    }

    public function resepHapus(Recipe $recipe)
    {
        $recipe->delete();

        return back()->with('success', 'Bahan dihapus dari resep.');
    }
}
