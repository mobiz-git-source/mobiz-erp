<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaterSales extends Model
{
    protected $fillable = ['customer_id', 'no_of_coupon', 'in_date', 'in_time','no_of_empty_bottile','store_id','user_id'];

   
}
