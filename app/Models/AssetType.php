<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth; 
use Illuminate\Database\Eloquent\SoftDeletes;
class AssetType extends Model
{
      protected $table = 'products';
    protected $fillable = ['code', 'name', 'assetAccounts_gl_id','base_unit_id', 'accrual_gl_id',
    'asset_type','revenue_gl_id','liability_gl_id'];

       use HasFactory,SoftDeletes;
    public function accounts()
    {
        return $this->belongsTo(AccountHead::class, 'assetAccounts_gl_id');
    }

     public function accrual()
    {
        return $this->belongsTo(AccountHead::class, 'accrual_gl_id');
    }
   
     public function revenue()
    {
        return $this->belongsTo(AccountHead::class, 'revenue_gl_id');
    }
       public function liability()
    {
        return $this->belongsTo(AccountHead::class, 'liability_gl_id');
    }
     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id)->where('status',1);
    }

    /**
     * (2026-11-16) "no category" is stored as NULL, never 0: products.category_id has a foreign key to category.id,
     * and 0 is not a category. The product form's "Select" option, asset types and service types send 0.
     */
    public function setCategoryIdAttribute($value)
    {
        $this->attributes['category_id'] = ($value === null || $value === '' || (int) $value === 0) ? null : (int) $value;
    }
}
