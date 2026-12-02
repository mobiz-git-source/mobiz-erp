<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class OpeningStockExel extends Model
{
    protected $table = 'opening_customer_stock_exel';
    protected $fillable = ['id', 'date','customer','product','unit','stock','depositamount','productserial','store_id'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
   
   
}
