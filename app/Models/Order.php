<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model 
{
    use SoftDeletes;
    //
    protected $fillable = [
        'user_id',
        'total_price',
        'status',
        'deleted_at'
    ];
        public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    protected $dates=['deleted_at'];
}
