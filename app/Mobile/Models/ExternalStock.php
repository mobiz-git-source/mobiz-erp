<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExternalStock extends Model
{
    protected $table = 'externalstock';
    protected $fillable = ['id','store_code','product_code','unit','qty'];
    use HasFactory,SoftDeletes;
    public static function create_stock($request)
    {
   
       return self::create($request->all());
    }
}
