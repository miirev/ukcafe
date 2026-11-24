<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = ['kode', 'nama', 'category_id', 'harga_jual', 'aktif'];

    protected $casts = ['aktif' => 'boolean', 'harga_jual' => 'integer'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function recipes()
    {
        return $this->hasMany(Recipe::class);
    }

    /** HPP = jumlah (takaran x harga bahan per satuan dasar). Perlu eager load recipes.ingredient. */
    public function hpp(): float
    {
        return (float) $this->recipes->sum(fn ($r) => $r->takaran * $r->ingredient->harga_per_satuan);
    }

    public function margin(): float
    {
        return $this->harga_jual - $this->hpp();
    }

    public function marginPersen(): float
    {
        return $this->harga_jual > 0 ? $this->margin() / $this->harga_jual * 100 : 0;
    }

    public function ketersediaan(): string
    {
        if (! $this->aktif) {
            return 'Nonaktif';
        }
        if ($this->recipes->isEmpty()) {
            return 'Tanpa resep';
        }
        foreach ($this->recipes as $r) {
            if ($r->ingredient->stok + 1e-9 < $r->takaran) {
                return 'Habis';
            }
        }

        return 'Tersedia';
    }
}
