<?php
namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Model;

class CouponDetail extends Model
{
    protected $fillable = ['coupon_master_id', 'serial_no', 'barcode', 'value','status','coupen_type'];

    public function couponMaster()
    {
        return $this->belongsTo(CouponMaster::class);
    }
}
