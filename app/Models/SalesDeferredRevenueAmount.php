<?php

// app/Models/SalesDeferredRevenueAmount.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class SalesDeferredRevenueAmount extends Model
{
     use HasFactory,SoftDeletes;
    protected $table = 'sales_deferred_revenue_amount';
    
    protected $fillable = [
        'sales_id',
        'product_id',
        'month_no',
        'recognition_date',
        'amount',
        'narration',
        'customer_id',
        'revenue_gl_id',
        'liability_gl_id',
        'store_id',
        'user_id'
    ];
}
