<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class WorkCenter extends Model
{
    protected $table = 'work_center';
    protected $fillable = ['id', 'name','store_id','status','is_packing'];
    use HasFactory,SoftDeletes;
    public static function create_workcenter($request)
    {
        $request['store_id']=Auth::user()->store_id;
        self::create($request->all());
    }
    public static function update_workcenter($request,$workCenter)
    {
        $request['store_id']=Auth::user()->store_id;
        $workCenter->update($request->all());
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
