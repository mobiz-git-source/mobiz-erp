<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Department extends Model
{
    protected $table = 'department';
    protected $fillable = ['id', 'name','description','store_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_department($request)
    {
   
        $request['store_id']=Auth::user()->store_id;
         return self::create($request->all());
    }
    public static function update_department($request,$department)
    {
        $request['store_id']=Auth::user()->store_id;
        $department->update($request->all());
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
