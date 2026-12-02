<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExternalProductDetail extends Model
{
    protected $table = 'externalproduct_detail';
    protected $fillable = ['id','master_id','unit_type','base_unit','convert_qty','rate','minimum_rate','barcode'];
    use HasFactory,SoftDeletes;
    public static function create_product($request)
    {
   
       return self::create($request->all());
    }
   
}
