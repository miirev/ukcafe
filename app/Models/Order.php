<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function usages()
    {
        return $this->hasMany(OrderUsage::class);
    }

    public function pelanggan()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public const ALUR = ['Baru', 'Diproses', 'Selesai'];

    public function statusBerikutnya(): ?string
    {
        $i = array_search($this->status, self::ALUR, true);

        return ($i === false) ? null : (self::ALUR[$i + 1] ?? null);
    }
}
