<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class SupplierOpeningBalance extends Model
{
    use HasFactory;

      protected $table = 'supplier_opening_balance';
    protected $fillable = ['id', 'invoice_date','supplier_id','invoice_no','invoice_amount','balance_amount','store_id','invoice_type
    '];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
   
    public function customer(){
       
     return $this->hasMany('App\Models\Supplier','id','supplier_id');
  }
  public function scopeStore($query)
  {
       return $query->where('store_id',Auth::user()->store_id);
  }
  
   public function scopeCustomerData($query,$customer)
  {
       return $query->where('supplier_id',$customer);
  }
}
