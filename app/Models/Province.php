<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class Province extends Model
{
    protected $table = 'province';
    protected $fillable = ['id', 'name','country_id','status','store_id','user_id'];
    use HasFactory,SoftDeletes;
    public static function create_province($request)
    {
        $province = new self;
        $province->name = $request->name;
        $province->status = $request->status;
          $province->country_id = $request->country_id;
        $province->store_id = Auth::user()->store_id;
        $province->user_id = Auth::user()->id;
        $province->save();
        return $province;
    }
public static function update_province($request, $province)
{
    $province->name = $request->name;
    $province->country_id = $request->country_id;
    $province->status = $request->status;
     $province->store_id = Auth::user()->store_id;
        $province->user_id = Auth::user()->id;
    $province->save();
}
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
   public function country()
{
    return $this->belongsTo(Country::class, 'country_id');
}
     public function customers()
     {
         return $this->hasMany(Customer::class, 'province_id');
     }
       public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
