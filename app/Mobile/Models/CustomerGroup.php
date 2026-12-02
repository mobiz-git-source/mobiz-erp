<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class CustomerGroup extends Model
{
    use HasFactory;
    protected $table = 'customer_groups';
   
    protected $fillable = ['name', 'description','store_id'];
    public function customers()
    {
        return $this->belongsToMany(Customer::class, 'customer_group_customer', 'customer_group_id', 'customer_id')
                    ->withTimestamps();
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
