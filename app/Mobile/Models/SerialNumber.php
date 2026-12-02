<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class SerialNumber extends Model
{
    protected $table = 'item_serial_number';
    protected $fillable = ['id', 'item_id','goods_out_id','goods_out_detail_id','serial_number','store_id'];
    use HasFactory,SoftDeletes;
   
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
