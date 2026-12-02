<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class PayrollSetup extends Model
{
    protected $table = 'payroll_setup_table';
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
