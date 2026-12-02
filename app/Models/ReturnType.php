<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class ReturnType extends Model
{
    protected $table = 'return_type';
    protected $fillable = ['id','name','add_to_stock','type', 'store_id','status'];
    use HasFactory;
   public static function create_return_type($request)
{
    $request['store_id'] = Auth::user()->store_id;

    $return_type = self::create($request->all());   // ✅ capture the created model

    return $return_type;
}
     public static function update_return_type($request,$return_type)
    {
        $request['store_id']=Auth::user()->store_id;
        $return_type->update($request->all());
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
