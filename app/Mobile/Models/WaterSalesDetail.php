<?php
namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Model;

class WaterSalesDetail extends Model
{
    protected $table = 'water_coupon_sale_detail';
    protected $fillable = ['water_coupon_sale_id', 'serial_id', 'serial_no', 'customer_id','store_id','user_id'];

    public function couponMaster()
    {
        return $this->belongsTo(WaterSales::class);
    }
}
