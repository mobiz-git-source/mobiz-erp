<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProformaOrderDetailApi extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'proforma_order_detail';

    protected $fillable = [
        'id',
        'in_date',
        'goods_out_id',
        'item_id',
        'product_type',
        'unit',
        'convert_qty',
        'quantity',
        'approved_quantity',
        'invoiced_quantity',
        'planned_qty',
        'rate',
        'prodiscount',
        'taxable',
        'tax_amt',
        'mrp',
        'amount',
        'van_id',
        'user_id',
        'customer_id',
        'store_id',
        'ProductCode',
        'ProductUnitId',
        'UOM',
        'status',
        'description',
        'close_status',
    ];

    protected $casts = [
        'in_date' => 'date:Y-m-d',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}