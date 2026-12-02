<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class PurchaseOrder extends Model
{
    protected $table = 'purchase_order';
    protected $fillable = ['id', 'warehouse_id','store_id','supplier_id','bill_mode','user_id','in_date','in_time','invoice_no','ref_no','ref_date','other_charge','discount_type','discounted_amount','discount','round_off','total','total_tax','grand_total','grand_total','receipt','balance','status','grn_id','narration','dalivery_date','delivery_terms','peyment_terms'];
    use HasFactory,SoftDeletes;
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function warehouse(){
        
     return $this->hasMany(Warehouse::class,'id','warehouse_id');
  } 
  public function supplier(){
        
     return $this->hasMany(Supplier::class,'id','supplier_id');
  }
   public function customer()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
       public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function detail(){
     return $this->hasMany('App\Models\PurchaseOrderDetail','purchase_id')
       ->join('products','products.id','=','purchase_order_detail.item_id')
       ->join('units','units.id','=','purchase_order_detail.unit')
        ->join('taxes','taxes.id','=','products.tax_id')->select('purchase_order_detail.*','products.*','units.name as unit','taxes.percentage','purchase_order_detail.unit as unit_id');
      
  }
}
