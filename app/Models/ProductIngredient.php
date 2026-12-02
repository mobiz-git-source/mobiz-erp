<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductIngredient extends Model
{
      protected $table = 'product_ingredients';
   use HasFactory,SoftDeletes;

 protected $fillable = [
       'product_id',
        'ingredient_name_en',
        'ingredient_name_ar',
        'net_weight',
        'store_id',
        'user_id',
        'status'
    ];

        public function product()
{
    return $this->belongsTo(Product::class, 'product_id');
}

  public function scopeStore($query)
    {
         return $query->where('product_detail.store_id',Auth::user()->store_id);
    }
}
