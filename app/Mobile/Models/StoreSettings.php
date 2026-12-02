<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class StoreSettings extends Model
{
    protected $table = 'store_settings';
    protected $fillable = ['id', 'store_id','vat_no_vat','so_rate','sales_rate','attendance'];
    use HasFactory;
   
}
