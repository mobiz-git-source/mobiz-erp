<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class CouponMaster extends Model
{
    protected $fillable = ['product_id', 'product_serial', 'total_value','start_serial', 'no_of_coupons','store_id','status','no_of_free_coupons'];

    public function product()
    {
        // return $this->belongsTo(Product::class);
        return $this->hasMany(Product::class,'id','product_id');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function couponDetails()
    {
        return $this->hasMany(CouponDetail::class);
    }
   
}
