<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PriceGroupRoute extends Model
{
    use HasFactory;

    protected $table = 'price_group_routes';
    protected $fillable = ['price_group_id', 'route_id', 'store_id'];

    public function priceGroup()
    {
        return $this->belongsTo(PriceGroup::class);
    }

    public function route()
    {
        return $this->belongsTo(Route::class);
    }

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
}