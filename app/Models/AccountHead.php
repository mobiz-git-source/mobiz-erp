<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class AccountHead extends Model

{
       use SoftDeletes;
    protected $table = 'account_heads';
    protected $fillable = [
        'code', 'name', 'account_type', 'classification', 'store_id', 'user_id','parent_id','supplier_cn_allowed','supplier_dn_allowed'
        ,'customer_cn_allowed','customer_dn_allowed','is_customer_advance','is_supplier_advance','is_emp_receivable','is_emp_discount','is_sales_discount',
        'is_purchase_discount','is_emp_sales_deduction','is_round_off','is_salary_advance_clearing',
    'is_inventory_write_off','is_pdc_receivable','is_pdc_payable'
    ];
    protected $dates = ['deleted_at'];

    // Define relationship for parent
    public function parent()
    {
        return $this->belongsTo(AccountHead::class, 'parent_id');
    }

    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

      // Scope for getting only Group accounts
    public function scopeGroups($query)
    {
        return $query->where('classification', 'Group');
    }
    
    // Scope for getting only Normal accounts
    public function scopeNormal($query)
    {
        return $query->where('classification', 'Normal');
    }

    public function children()
    {
        return $this->hasMany(AccountHead::class, 'parent_id', 'id');
    }

    public function childrenRecursive()
    {
        return $this->hasMany(AccountHead::class, 'parent_id', 'id')
                    ->with('childrenRecursive');
    }

    // Scope for top-level groups
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }
}
