<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class WaterReason extends Model
{
    protected $table = 'water_reason_master';
    protected $fillable = ['id','reasone','description','store_id'];
    use HasFactory,SoftDeletes;
    public static function create_reason($request)
    {
         $request['store_id']=Auth::user()->store_id;
        self::create($request->all());
    }
    public static function update_reason($request,$visit_reason)
    {
         $request['store_id']=Auth::user()->store_id;
        $visit_reason->update($request->all());
    }
   
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
