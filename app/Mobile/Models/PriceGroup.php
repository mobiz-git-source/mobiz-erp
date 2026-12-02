<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceGroup extends Model
{
    use HasFactory;
    protected $table = 'price_groups';
    protected $fillable = ['name', 'description'];
    public function products()
    {
        return $this->belongsToMany(Product::class, 'price_group_product')->withPivot('rate', 'min_rate');
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
}
