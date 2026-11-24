<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\OrderUsage;
use App\Models\StockIn;
use App\Services\SupplierService;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BahanController extends Controller
{
    public function index(Request $r)
    {
        app(SupplierService::class)->sinkronBerkala();

        $q = trim((string) $r->query('q'));
        $bahan = Ingredient::when($q !== '', fn ($x) => $x->where('nama', 'like', "%$q%"))->orderBy('nama')->get();

        return view('manajer.bahan', [
            'bahan' => $bahan, 'q' => $q,
            'semua' => Ingredient::orderBy('nama')->get(['id', 'nama', 'satuan']),
            'jumlahMenipis' => Ingredient::menipis()->count(),
            'riwayat' => StockIn::with('ingredient')->latest('id')->limit(8)->get(),
        ]);
    }

    private function namaRule(?int $ignoreId): array
    {
        return ['required', 'string', 'max:100', function ($attr, $v, $fail) use ($ignoreId) {
            $ada = Ingredient::where('nama_key', Text::key($v))->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists();
            if ($ada) {
                $fail('Nama bahan sudah ada (beda huruf besar/kecil atau spasi di awal/akhir dianggap sama).');
            }
        }];
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'nama' => $this->namaRule(null),
            'satuan' => 'required|in:g,ml,pcs',
            'stok' => 'nullable|numeric|min:0|max:99999999',
            'stok_minimum' => 'nullable|numeric|min:0|max:99999999',
            'harga_per_satuan' => 'nullable|numeric|min:0|max:99999999',
        ]);
        Ingredient::create([
            'nama' => $d['nama'], 'satuan' => $d['satuan'], 'stok' => $d['stok'] ?? 0,
            'stok_minimum' => $d['stok_minimum'] ?? 0, 'harga_per_satuan' => $d['harga_per_satuan'] ?? 0,
        ]);

        return back()->with('success', 'Bahan ditambahkan.');
    }

    public function update(Request $r, Ingredient $ingredient)
    {
        // satuan dasar & stok tidak diubah di sini (stok hanya lewat stok masuk)
        $d = $r->validate([
            'nama' => $this->namaRule($ingredient->id),
            'harga_per_satuan' => 'nullable|numeric|min:0|max:99999999',
        ]);
        $ingredient->update(['nama' => $d['nama'], 'harga_per_satuan' => $d['harga_per_satuan'] ?? $ingredient->harga_per_satuan]);

        return back()->with('success', 'Bahan diperbarui.');
    }

    public function destroy(Ingredient $ingredient)
    {
        if ($ingredient->recipes()->exists() || OrderUsage::where('ingredient_id', $ingredient->id)->exists() || StockIn::where('ingredient_id', $ingredient->id)->exists()) {
            throw new BusinessException('Bahan sudah dipakai di resep / riwayat dan tidak dapat dihapus.', 422);
        }
        $ingredient->delete();

        return back()->with('success', 'Bahan dihapus.');
    }

    /** Batas minimum per bahan (dalam satuan dasar bahan itu). */
    public function minimum(Request $r, Ingredient $ingredient)
    {
        $d = $r->validate(['stok_minimum' => 'required|numeric|min:0|max:99999999']);
        $ingredient->update(['stok_minimum' => $d['stok_minimum']]);

        return back()->with('success', "Batas minimum {$ingredient->nama} diatur ke ".angka($d['stok_minimum'])." {$ingredient->satuan}.");
    }

    public function stokMasuk(Request $r)
    {
        $d = $r->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'jumlah' => 'required|numeric|gt:0|max:99999999',
            'tanggal' => 'required|date|before_or_equal:today',
            'total_biaya' => 'nullable|integer|min:0',
            'pemasok' => 'nullable|string|max:100',
        ]);
        DB::transaction(function () use ($d, $r) {
            $b = Ingredient::whereKey($d['ingredient_id'])->lockForUpdate()->first();
            $b->stok = round($b->stok + $d['jumlah'], 3);
            $b->save();
            StockIn::create([
                'ingredient_id' => $b->id, 'tanggal' => $d['tanggal'], 'jumlah' => $d['jumlah'],
                'total_biaya' => $d['total_biaya'] ?? null, 'pemasok' => $d['pemasok'] ?? null, 'user_id' => $r->user()->id,
            ]);
        });

        return back()->with('success', 'Stok masuk dicatat.');
    }
}
