<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Van extends Model
{
    protected $table = 'vans';
    protected $fillable = ['id', 'name','van_type','description','store_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_van($request)
    {
        $request['store_id']=Auth::user()->store_id;
      return   self::create($request->all());
    }
    public static function update_van($request,$van)
    {
        $request['store_id']=Auth::user()->store_id;
        $van->update($request->all());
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
