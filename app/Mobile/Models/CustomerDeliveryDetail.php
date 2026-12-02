<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class CustomerDeliveryDetail extends Model
{
    protected $table = 'customer_delivery_detail';
    protected $fillable = ['id', 'customer_delivery_id','goods_out_id','invoice_no','store_id'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_customer_delivery_detail($master_id,$goods_out_id,$invoice_no,$store_id)
    {
         
       $master =new  self;
       $master->customer_delivery_id=$master_id;
       $master->goods_out_id=$goods_out_id;
       $master->invoice_no=$invoice_no;
       $master->store_id=$store_id;
       $master->save();
        return $master;
    }
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
}
