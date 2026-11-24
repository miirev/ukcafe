<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    protected $fillable = ['kode', 'nama', 'satuan', 'stok', 'stok_minimum', 'harga_per_satuan', 'harga_diperbarui'];

    protected $casts = [
        'stok' => 'float', 'stok_minimum' => 'float', 'harga_per_satuan' => 'float',
        'harga_diperbarui' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (Ingredient $i) {
            $i->nama = trim(preg_replace('/\s+/u', ' ', $i->nama));
            $i->nama_key = Text::key($i->nama);
        });
    }

    public function recipes()
    {
        return $this->hasMany(Recipe::class);
    }

    public function scopeMenipis($q)
    {
        return $q->whereColumn('stok', '<=', 'stok_minimum');
    }
}