<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class BuldingDetail extends Model
{
    protected $table = 'bulding_detail';
    protected $fillable = ['id', 'bulding_id','document','doc_type','doc_number','doc_issue_date','doc_expiry_date','store_id','user_id'];
    use HasFactory,SoftDeletes;
    public static function create_data($request)
    {
        self::create($request->all());
    }
    public static function update_data($request,$buldingDetail)
    {
        $buldingDetail->update($request->all());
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
