<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ChequeCollectionMaster extends Model
{
    protected $table = 'cheque_collection_master';
  
    use HasFactory,SoftDeletes;
  
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
        public function customer()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}
public function group()
{
    return $this->belongsTo(CustomerGroup::class, 'customer_id');
}
    public function customergroup(){
     
     return $this->hasMany(CustomerGroup::class,'id','customer_group_id');
  }
  public function groupChequeCollection(){
     
     return $this->hasMany(GroupChequeCollection::class,'id','cheque_receipt_id');
  }
  
}
