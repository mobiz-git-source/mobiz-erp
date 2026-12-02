<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class DmsType extends Model
{
    protected $table = 'dms_type';
    protected $fillable = ['id', 'name','type','store_id','user_id'];
    use HasFactory,SoftDeletes;


    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
