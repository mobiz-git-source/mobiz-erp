<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tariffmaster extends Model
{
     protected $table = 'tariffs_master';
    protected $fillable = ['id', 'customer_id','reference_no','valid_from','valid_to','status',
    'charge_id','type','basis','rate','storage_type','warehouse_id','store_id','user_id',];
    use HasFactory,SoftDeletes;

     public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

      public function charge()
    {
        return $this->belongsTo(ChargeMaster::class, 'charge_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
