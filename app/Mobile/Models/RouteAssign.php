<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class RouteAssign extends Model
{
    protected $table = 'route_assign';
    protected $fillable = ['id','route_id', 'van_id','user_id','description','store_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_route_assign($request)
    {
        $request['store_id']=Auth::user()->store_id;
        self::create($request->all());
    }
    public static function update_route_assign($request,$routeAssign)
    {
        $request['store_id']=Auth::user()->store_id;
        $routeAssign->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function van(){
        
        return $this->hasMany(Van::class,'id','van_id');
     }
     public function route(){
        
        return $this->hasMany(Route::class,'id','route_id');
     }
     public function user(){
        
        return $this->hasMany(User::class,'id','user_id');
     }
}
