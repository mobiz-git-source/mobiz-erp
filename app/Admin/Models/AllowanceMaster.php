<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class AllowanceMaster extends Model
{
    protected $table = 'allowance_master';

    protected $fillable = ['name','allowance_type','store_id','user_id','leave_salary_applicable','pay_percentage','gl_id'];
    use HasFactory,SoftDeletes;


    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
     public function accountHead()
{
    return $this->belongsTo(AccountHead::class, 'gl_id');
}
}
