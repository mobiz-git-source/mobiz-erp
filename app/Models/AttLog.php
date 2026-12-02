<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class AttLog extends Model
{
          use HasFactory,SoftDeletes;
    protected $table = 'attlog';
    protected $fillable = [
    'employeeID',
    'authDateTime',
    'authDate',
    'authTime',
    'direction',
    'deviceName',
    'deviceSN',
    'personName',
    'cardNo',
    'authresult',
    'authType',
];
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
