<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class EmbShiftLink extends Model
{
    protected $table = 'emp_shift_link';
  protected $fillable = [
    'payroll_id',
    'shift_master_id',
    'is_default',
    'store_id',
    'user_id',
];
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
  
}
