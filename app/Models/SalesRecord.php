<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesRecord extends Model
{
    //
    protected $fillable = [
        'medicine_id',
        'quantity',
        'selling_price',
        'total_price',
        'sale_date',
        'profit',
        'patient_id' 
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
