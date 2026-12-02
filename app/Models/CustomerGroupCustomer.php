<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class CustomerGroupCustomer extends Model
{
    use HasFactory;
    protected $table = 'customer_group_customer';
    protected $fillable = ['customer_group_id', 'customer_id','store_id'];
   

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function customer()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}
}
