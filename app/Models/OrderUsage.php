<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderUsage extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['jumlah' => 'float'];

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }
}
