<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Branch extends Model
{
     use HasFactory,SoftDeletes;
      protected $table = 'branches';
    protected $fillable = [
        'branch_id',
        'branch_name',
        'address',
        'phone',
        'email',
        'store_id',
        'is_default'
    ];


    public function users()
{
    return $this->belongsToMany(
        User::class,
        'user_branch_links',
        'branch_id',
        'user_id'
    );
}
 public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}