<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailySalesReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_date', 'data', 'total_orders', 'total_revenue'
    ];

    protected $casts = [
        'data' => 'array',
        'report_date' => 'date',
    ];
}