<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ServiceType extends Model
{ 
      protected $table = 'products';
    protected $fillable = ['code', 'name', 'expense_gl_id','revenue_gl_id','base_unit_id','deduction_code','expense_type','tax_id','tax_percentage'];

       use HasFactory,SoftDeletes;
    public function accounts()
    {
        return $this->belongsTo(AccountHead::class, 'expense_gl_id');
    }
     public function revenueaccounts()
    {
        return $this->belongsTo(AccountHead::class, 'revenue_gl_id');
    }
     public function units()
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }
    
     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id)->where('status',1);
    }

    
     public function deduction()
    {
        return $this->belongsTo(AllowanceMaster::class, 'deduction_code');
    }

    
     public function tax()
    {
        return $this->belongsTo(Tax::class, 'tax_id');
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
