<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRecord extends Model
{
    //
     protected $fillable = [
        'medicine_id',
        'quantity',
        'purchase_price',
        'total_cost',
        'purchase_date',

    ];

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }
    public function glasse()
    {
        return $this->belongsTo(Glasse::class);
    }
}
