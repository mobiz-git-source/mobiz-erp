<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Schedule extends Model
{
    protected $table = 'schedule';
    use HasFactory,SoftDeletes;
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopeUser($query,$user)
    {
         return $query->where('user_id',$user);
    }
    public function scopeRoute($query,$route)
    {
         return $query->where('route_id',$route);
    }
//     public function customer()
// {
//     return $this->belongsTo(Customer::class);
// }
public function customer()
{
    return $this->hasMany(Customer::class,'id','customer_id'); // Adjust `Customer` if your related model's name is different
}
//     public function customer(){
        
//         return $this->hasMany(Customer::class,'id','customer_id')->select(['id','name']);
//      }
}
