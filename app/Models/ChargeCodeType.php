<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class ChargeCodeType extends Model
{
    use HasFactory;
    protected $table = 'charge_code_type';
    use HasFactory,SoftDeletes;
}
