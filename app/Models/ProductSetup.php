<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ProductSetup extends Model
{
    use HasFactory;

    protected $table = 'product_setup';

    protected $fillable = [
        'name',
        'cogs_required',
        'inventory_required',
        'inventory_gl_id',
        'sellable',
        'is_active',
        'store_id',
        'cogs_gl_id',
        'scrap_sales_gl_id'
    ];
     public function inventoryAccount()
    {
        return $this->belongsTo(AccountHead::class, 'inventory_gl_id');
    }
     public function cogsgl()
    {
        return $this->belongsTo(AccountHead::class, 'cogs_gl_id');
    }


     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scrapSalesGl()
{
    return $this->belongsTo(AccountHead::class, 'scrap_sales_gl_id');
}
}