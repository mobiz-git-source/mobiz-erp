<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Brand extends Model
{
    protected $table = 'brands';
    protected $fillable = ['id', 'name','store_id','status'];
    use HasFactory,SoftDeletes;
   public static function create_brand($request)
{
    $request['store_id'] = Auth::user()->store_id;
    return self::create($request->all());  // ✅ Add 'return'
}
    public static function update_brand($request,$brand)
    {
        $request['store_id']=Auth::user()->store_id;
        $brand->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
