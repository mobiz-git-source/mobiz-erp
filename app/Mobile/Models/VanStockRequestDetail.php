<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class VanStockRequestDetail extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'van_request_detail';
}
