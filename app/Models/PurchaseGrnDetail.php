<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class PurchaseGrnDetail extends Model
{
    protected $table = 'purchase_grn_detail';
    protected $fillable = ['id', 'purchase_id','item_id','quantity','unit','convert_qty','rate','prodiscount','taxable','tax_amt','mrp','amount','store_id','user_id','supplier_id','status','product_type','batch_code','expiry'];
    use HasFactory,SoftDeletes;
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function product(){
        
     return $this->hasMany(Product::class,'id','item_id');
     }
    
     public function units(){
        
     return $this->hasMany(Unit::class,'id','unit');
     }
     public function unitDetail()
{
    return $this->belongsTo(Unit::class, 'unit', 'id'); // Adjust foreign/local key if needed
}
}
