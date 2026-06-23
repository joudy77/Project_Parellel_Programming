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

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}