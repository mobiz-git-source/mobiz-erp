<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class WaterReason extends Model
{
    protected $table = 'water_reason_master';
    protected $fillable = ['id','reasone','description','store_id'];
    use HasFactory,SoftDeletes;
   
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
}
