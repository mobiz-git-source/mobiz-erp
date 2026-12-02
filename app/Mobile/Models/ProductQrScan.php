<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductQrScan extends Model
{
    use HasFactory;
        protected $table = 'product_qr_scans';

     protected $fillable = [
        'product_id',
        'unit_id',
        'quantity',
        'user_id',
        'store_id'
    ];
}
