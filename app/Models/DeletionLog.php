<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeletionLog extends Model
{
    //
    protected $fillable = [
        'user_id', 
        'delete_count',
        'role'
        
    ];
}
