<?php

namespace App\Models;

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
                    ->withTimestamps()
                    // (2026-11-17) links removed with deleted_at set are not members (group receipts already skip them)
                    ->wherePivotNull('deleted_at');
    }
    public function scopeStore($query)
    {
         // (2026-11-17) deleted groups (deleted_at set) are left out everywhere a store's groups are listed
         return $query->where('customer_groups.store_id', Auth::user()->store_id)->whereNull('customer_groups.deleted_at');
    }
}
