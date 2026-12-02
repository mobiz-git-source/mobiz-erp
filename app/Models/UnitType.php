<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class UnitType extends Model
{
    protected $table = 'unit_type';
    protected $fillable = ['id', 'name','store_id','user_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_data($request)
    {
   
      return  self::create($request->all());
    }
    public static function update_data($request,$updatedata)
    {
       return $updatedata->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query,$store_id)
    {
         return $query->where('store_id',$store_id);
    }
    
}
