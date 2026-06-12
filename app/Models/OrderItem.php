<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'user_id',
        'order_id',
        'product_id',
        'quantity',
        'price',
        'status',
    ];

    protected $appends = ['quant_price'];

    // Accessor مطلوب لأن $appends يحتاج getter
    public function getQuantPriceAttribute()
    {
        return ($this->quantity ?? 0) * ($this->price ?? 0);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    protected static function booted()
    {
        static::saving(function ($item) {
            $item->quant_price = ($item->quantity ?? 0) * ($item->price ?? 0);
        });
    }
}