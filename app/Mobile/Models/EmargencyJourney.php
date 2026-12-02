<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class EmargencyJourney extends Model
{
    protected $table = 'emargency_journey';
    protected $fillable = ['id', 'in_date','customer_id','route_id','user_id','description','store_id','status'];
    use HasFactory,SoftDeletes;
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
    public function scopeUser($query,$user)
    {
         return $query->where('user_id',$user);
    }
    public function user(){
        
        return $this->hasMany(User::class,'id','user_id');
     }
     public function customer(){
        
        return $this->hasMany(Customer::class,'id','customer_id');
     }
     public function route(){
        
        return $this->hasMany(Route::class,'id','route_id');
     }
}
