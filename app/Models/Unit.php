<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Unit extends Model
{
    protected $table = 'units';
    protected $fillable = ['id', 'name','description','store_id','status','is_packing_unit'];
    use HasFactory,SoftDeletes;
    public static function create_unit($request)
    {
        $request['store_id']=Auth::user()->store_id;
       return  self::create($request->all());
    }
    public static function update_unit($request,$unit)
    {
        $request['store_id']=Auth::user()->store_id;
        $unit->update($request->all());
    }
    public function scopeKgUnit($query)
{
    return $query->where('kg_unit', 1);
}  
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

       protected static function booted()
    {
        static::deleting(function ($unit) {
            // Check if unit is used in product_detail
            $exists = ProductDetail::where('unit', $unit->id)
                ->orWhere('base_unit', $unit->id)
                ->orWhere('ProductUnitId', $unit->id)
                ->exists();

            if ($exists) {
                throw new \Exception('Cannot delete this unit because it is being used in product details.');
            }
        });
    }
}
