<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Table extends Model
{
    protected $table = 'tables';
    protected $fillable = ['id', 'name','code','cheir','store_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_table($request)
    {
        $request['store_id']=Auth::user()->store_id;
        self::create($request->all());
    }
    public static function update_table($request,$tables)
    { 
        $request['store_id']=Auth::user()->store_id;
        $tables->update($request->all());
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
