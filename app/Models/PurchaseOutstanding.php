<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class PurchaseOutstanding extends Model
{
    protected $table = 'purchase_outstanding';
   use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_master($request,$invoice_type)
    {
      $master_create=new PurchaseOutstanding;
      $master_create->customer_id=$request->supplier_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=$request->in_date;
      $master_create->invoice_type=$invoice_type;
        $master_create->amount=$request->grand_total;
        $master_create->paid=0;
        $master_create->warehouse_id=$request->warehouse_id;
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      $master_create->remarks=$request->remarks;
      $master_create->transaction_status=0;
      $master_create->save();
    }

    public static function create_master_purchase($request,$invoice_type)
    {
      $master_create=new PurchaseOutstanding;
      $master_create->customer_id=$request->supplier_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=$request->in_date;
      $master_create->invoice_type=$invoice_type;
        $master_create->amount=-1*$request->grand_total;
        $master_create->paid=0;
        $master_create->warehouse_id=$request->warehouse_id;
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      $master_create->remarks=$request->remarks;
      $master_create->transaction_status=0;
      $master_create->save();
    }
    public static function update_master($request,$invoice_type)
    {
      $master_create=PurchaseOutstanding::where('master_id',$request->id)
      ->where('invoice_type',$invoice_type)->where('store_id',$request->store_id)->first();
      if($master_create){
      $master_create->supplier_id=$request->supplier_id;
      // $master_create->invoice_date=$request->in_date;
        $master_create->amount=$request->grand_total;
      $master_create->transaction_status=0;
      $master_create->save();
   
    }
  
    }
     public function supplier(){
       
       return $this->hasMany('App\Models\Supplier','id','supplier_id');
    }
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
    public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
  public function scopeSupllierData($query,$suplier)
    {
         return $query->where('supplier_id',$suplier);
    }
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function scopeCustomerData($query,$customer)
    {
         return $query->where('customer_id',$customer);
    }

       public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('invoice_date', [$from_date, $to_date]);
                           }
                            });
   } 
}
