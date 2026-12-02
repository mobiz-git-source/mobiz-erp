<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ShiftMaster extends Model
{
    protected $table = 'shift_master';
  
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
   public function employees()
{
    return $this->belongsToMany(PayrollMaster::class, 'emp_shift_link')
        ->withPivot('is_default')
        ->withTimestamps();
}
}
