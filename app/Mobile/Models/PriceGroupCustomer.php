<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PriceGroupCustomer extends Model
{
    use HasFactory,SoftDeletes;

    protected $fillable = ['price_group_id', 'customer_id', 'store_id'];

    public function priceGroup()
    {
        return $this->belongsTo(PriceGroup::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
}
