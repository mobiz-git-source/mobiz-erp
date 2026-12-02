<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class SupplierGroup extends Model
{
    use HasFactory;
    protected $table = 'supplier_groups';
   
    protected $fillable = ['name', 'description','store_id'];
    public function suppliers()
    {
        return $this->belongsToMany(Supplier::class, 'supplier_group_supplier', 'supplier_group_id', 'supplier_id')
                    ->withTimestamps();
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
