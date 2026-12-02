<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExternalProduct extends Model
{
    protected $table = 'externalproduct';
    protected $fillable = ['id','store_code','code','barcode','category','sub_category','tax','base_unit','base_unit_price','base_unit_qty','second_unit','second_unit_price','second_unit_qty','third_unit','third_unit_price','third_unit_qty'];
    use HasFactory,SoftDeletes;
    public static function create_product($request)
    {
   
       return self::create($request->all());
    }
    public static function update_customer($request,$customer)
    {
        $customer->update($request->all());
    }
}
