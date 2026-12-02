<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class Province extends Model
{
    use HasFactory;
    protected $table = 'province';
    protected $fillable = ['id', 'name','country_id','status','store_id','user_id'];
    
    use HasFactory,SoftDeletes;
    
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function country(){
        
        return $this->hasMany(Country::class,'id','country_id');
     }

public function scopeStore($query)
{
    if (Auth::check()) {
        return $query->where('store_id', Auth::user()->store_id);
    }

    if (request()->has('store_id')) {
        return $query->where('store_id', request('store_id'));
    }

    return $query;
}


}
