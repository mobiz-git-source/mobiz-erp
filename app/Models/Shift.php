<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Shift extends Model
{
    protected $table = 'shift';
    protected $fillable = ['id', 'name','store_id','shift_hours','labor_hour_cost','production_store','status','shift_type'];
    use HasFactory,SoftDeletes;
   public static function create_shift($request)
{
    $request['store_id'] = Auth::user()->store_id;
    $request['shift_type'] = $request->shift_type;  

    return self::create($request->all());   
}
    public static function update_shift($request,$brand)
    {
        $request['store_id']=Auth::user()->store_id;
        $brand->update($request->all());
    }
    public function warehouse(){
        
        return $this->hasMany(Warehouse::class,'id','production_store');
     }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopeWithProductionStore($query)
    {
      $storeId=Auth::user()->production_store;
      return $query->where('production_store', $storeId);
    //   return $query->where(function($query)use ($storeId) {
    //     if ($storeId) {
    //         $query->where('production_store', $storeId);
    //     }
    //      });

    }
}
