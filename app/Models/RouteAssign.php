<?php

namespace App\Models;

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
        // Check if route is already assigned in this store
        $existing = self::where('route_id', $request->route_id)
            ->where('store_id', Auth::user()->store_id)
            ->where('status', 1)
            ->exists();
            
        if ($existing) {
            throw new \Exception('This route is already assigned to another sales executive.');
        }
        
        $request['store_id'] = Auth::user()->store_id;
        return self::create($request->all());
    }
    
    public static function update_route_assign($request, $routeAssign)
    {
        // Check if route is already assigned to someone else
        if ($request->has('route_id') && $request->route_id != $routeAssign->route_id) {
            $existing = self::where('route_id', $request->route_id)
                ->where('store_id', Auth::user()->store_id)
                ->where('id', '!=', $routeAssign->id)
                ->where('status', 1)
                ->exists();
                
            if ($existing) {
                throw new \Exception('This route is already assigned to another sales executive.');
            }
        }
        
        $request['store_id'] = Auth::user()->store_id;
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
    // public function van(){
        
    //     return $this->hasMany(Van::class,'id','van_id');
    //  }
    //  public function route(){
        
    //     return $this->hasMany(Route::class,'id','route_id');
    //  }
  public function user()
{
    return $this->belongsTo(User::class, 'user_id');
}


public function van()
{
    return $this->belongsTo(Van::class);
}

public function route()
{
    return $this->belongsTo(Route::class);
}

}
