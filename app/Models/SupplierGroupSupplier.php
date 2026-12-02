<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class SupplierGroupSupplier extends Model
{
    use HasFactory;
    protected $table = 'supplier_group_supplier';
    protected $fillable = ['supplier_group_id', 'supplier_id','store_id'];
   

    public function suppliers()
    {
        return $this->hasMany(Supplier::class);
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function supplier()
{
    return $this->belongsTo(Supplier::class, 'supplier_id');
}
}
