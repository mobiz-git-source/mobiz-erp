<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PriceGroupCustomerGroup extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'price_group_customer_groups';
    protected $fillable = ['price_group_id', 'customer_group_id', 'store_id'];

    public function priceGroup()
    {
        return $this->belongsTo(PriceGroup::class);
    }

    public function customerGroup()
    {
        return $this->belongsTo(CustomerGroup::class);
    }

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
}