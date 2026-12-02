<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class PriceGroup extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'description','store_id'];
    public function products()
    {
        return $this->belongsToMany(Product::class, 'price_group_product')
                   ->withPivot(
        'id',
        'unit_id',
        'rate',
        'min_qty',
        'min_rate'
        
    );
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

     public function routes()
    {
        return $this->belongsToMany(Route::class, 'price_group_routes')
                    ->withPivot('id', 'store_id')
                    ->withTimestamps();
    }

    public function customer()
{
    return $this->belongsToMany(
        Customer::class,
        'price_group_customers'
    )
    ->withPivot('id', 'store_id')
    ->wherePivotNull('deleted_at')
    ->withTimestamps();
}
public function customerGroups()
    {
        return $this->belongsToMany(CustomerGroup::class, 'price_group_customer_groups', 'price_group_id', 'customer_group_id')
                    ->withPivot('store_id')
                    ->wherePivotNull('deleted_at');
    }
}
