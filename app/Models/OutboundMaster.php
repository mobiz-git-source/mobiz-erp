<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class OutboundMaster extends Model
{
use HasFactory,SoftDeletes;
     protected $table = 'outbound_master';
    protected $fillable = ['doc_number','reference_no','store_id','user_id','customer_id'];

     public function details()
    {
        return $this->hasMany(OutboundDetail::class, 'outbound_master_id');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function customer()
      {
        return $this->belongsTo(Customer::class,'customer_id');
      }
}
