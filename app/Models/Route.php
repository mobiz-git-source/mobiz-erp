<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Route extends Model
{
    protected $table = 'routes';
    protected $fillable = ['id','code', 'name','description','store_id','status'];
    use HasFactory,SoftDeletes;
   public static function create_route($request)
{
    $request['store_id'] = Auth::user()->store_id;

    return self::create($request->all());   // ✅ returns the created Route model
}
    public static function update_route($request,$route)
    {
        $request['store_id']=Auth::user()->store_id;
        $route->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
     public function priceGroups()
    {
        return $this->belongsToMany(PriceGroup::class, 'price_group_routes')
                    ->withPivot('id', 'store_id')
                    ->withTimestamps();
    }
}
