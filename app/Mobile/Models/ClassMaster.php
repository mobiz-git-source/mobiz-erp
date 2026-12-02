<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;


class ClassMaster extends Model
{
 use HasFactory,SoftDeletes;

      protected $table = 'class_masters';
     protected $fillable = [
        'name',
        'description',
        'store_id',
        'user_id',
    ];
       public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
