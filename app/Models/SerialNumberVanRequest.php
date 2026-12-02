<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class SerialNumberVanRequest extends Model
{
    protected $table = 'item_serial_number_van_request';
    protected $fillable = ['id', 'item_id','van_request_id','van_request_detail_id','serial_number','store_id'];
    use HasFactory,SoftDeletes;
   
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
