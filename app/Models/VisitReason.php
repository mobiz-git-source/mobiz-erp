<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class VisitReason extends Model
{
    protected $table = 'visits_reason_master';
    protected $fillable = ['id', 'vistit_type','reasone','description','store_id'];
    use HasFactory,SoftDeletes;
    public static function create_reason($request)
    {
         $request['store_id']=Auth::user()->store_id;
       return self::create($request->all());
    }
    public static function update_reason($request,$visit_reason)
    {
         $request['store_id']=Auth::user()->store_id;
        $visit_reason->update($request->all());
    }
    public function scopeVisit($query)
    {
         return $query->where('vistit_type','visit')->orderBy('id', 'asc');
    }
     public function scopeNonVisit($query)
    {
         return $query->where('vistit_type','non-visit')->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
