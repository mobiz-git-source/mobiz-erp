<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class GoodsOutDetailApi extends Model
{
    protected $table = 'goods_out_detail';
protected $fillable = [
    'goods_out_id',
    'item_id',
    'product_description',
    'product_type',
    'unit',
    'convert_qty',
    'quantity',
    'rate',
    'prodiscount',
    'taxable',
    'tax_amt',
    'mrp',
    'amount',
    'discounted_taxable',
    'discounted_tax_amt',
    'discounted_amount',
    'van_id',
    'user_id',
    'customer_id',
    'in_date',
    'foc_approval',
    'goods_out_order_detail_id',
    'cost_amount',
    'store_id',
    'status',
    'Item_status',
    'job_activity_id'
];    use HasFactory,SoftDeletes;
    
    public static function create_goods_out_detail($request)
    {
        $request['store_id']=Auth::user()->store_id;
        self::create($request->all());
    }
    public static function update_goods_out_detail($request,$goods_out)
    {
        $request['store_id']=Auth::user()->store_id;
        $goods_out->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
 
   
}
