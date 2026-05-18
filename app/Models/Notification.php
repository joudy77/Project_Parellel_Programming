<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    //
    protected $fillable=['id','response','is_read','title','content','user_id','date','doctor_id'];
    
    public function user(){
        return $this->belongsTo(User::class);
    }
}
