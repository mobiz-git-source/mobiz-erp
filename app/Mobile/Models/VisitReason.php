<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class VisitReason extends Model
{
    protected $table = 'visits_reason_master';
    protected $fillable = ['id', 'vistit_type','reasone','description','store_id'];
    use HasFactory,SoftDeletes;
    public static function create_category($request)
    {
        self::create($request->all());
    }
    public static function update_category($request)
    {
        $category->update($request->all());
    }
    public function scopeVisit($query)
    {
         return $query->where('vistit_type','visit')->orderBy('id', 'asc');
    }
     public function scopeNonVisit($query)
    {
         return $query->where('vistit_type','non-visit')->orderBy('id', 'asc');
    }
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
}
