<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'price',
        'description',
        'avail_quantity',
        'version',
    ];

    // علاقة مطلوبة لـ getTopProducts في ProductCacheService
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}