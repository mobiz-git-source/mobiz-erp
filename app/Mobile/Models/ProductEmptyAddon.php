<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductEmptyAddon extends Model
{
    protected $table = 'product_empty_addon';
    protected $fillable = ['id', 'store_id','product_id','addon_product_id'];
    use HasFactory,SoftDeletes;
   
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
}
