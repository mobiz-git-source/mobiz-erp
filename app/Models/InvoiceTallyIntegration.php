<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class InvoiceTallyIntegration extends Model
{
    protected $table = 'customer_opening_balance';
    protected $fillable = ['id', 'invoice_date','customer_id','invoice_no','invoice_amount','balance_amount','store_id','invoice_type','cr','dr'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
   
    public function customer(){
       
     return $this->belongsTo('App\Models\Customer','customer_id','id');
  }
  public function scopeStore($query)
  {
       return $query->where('store_id',Auth::user()->store_id);
  }
  
   public function scopeCustomerData($query,$customer)
  {
       return $query->where('customer_id',$customer);
  }
}
