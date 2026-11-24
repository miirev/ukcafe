<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $kategori = trim((string) $r->query('kategori'));

        $menus = Menu::with(['category', 'recipes.ingredient'])->where('aktif', true)
            ->when($q !== '', fn ($x) => $x->where('nama', 'like', "%$q%"))
            ->when($kategori !== '', fn ($x) => $x->whereHas('category', fn ($c) => $c->where('nama', $kategori)))
            ->orderBy('category_id')->orderBy('nama')->get();

        return response()->json(['data' => $menus->map(function ($m) {
            $s = $m->ketersediaan();

            return [
                'id' => $m->id, 'kode' => $m->kode, 'nama' => $m->nama, 'kategori' => $m->category->nama,
                'harga' => $m->harga_jual, 'status' => $s, 'bisa_dipesan' => $s === 'Tersedia',
            ];
        })->values()]);
    }
}
