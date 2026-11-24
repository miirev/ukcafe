<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockIn extends Model
{
    protected $guarded = [];

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'float'];

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }
}
