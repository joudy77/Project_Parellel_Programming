<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    //
    protected $fillable = [
        'user_id',
        'order_id',
        'product_id',
        'quantity',
        'price',
        'status'
    ];
    protected $appends = ['quant_price'];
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