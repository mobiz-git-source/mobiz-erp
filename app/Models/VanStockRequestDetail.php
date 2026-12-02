<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class VanStockRequestDetail extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'van_request_detail';

    public function unitMaster()
    {
        return $this->belongsTo(\App\Models\Unit::class, 'unit', 'id');
    }
}
