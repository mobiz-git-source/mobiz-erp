<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class StoreSettings extends Model
{
    protected $table = 'store_settings';
    protected $fillable = ['id', 'store_id','vat_no_vat','so_rate','sales_rate','attendance','discount','validate_qty_in_so','validate_qty_in_sales','integration_type','so_integration','invoice_integration','auto_offload_for_return','recent_sales_order','salesman_wise_sales_order','sales_order_summary','sales_order_percentage_summary','recent_sales','salesman_wise_sales','sales_summary',
    'sales_percentage_summary','printer','barcode_in_invoice','multibranch','account_posting','allow_new_product','allow_back_date','route_applicable','invoice_no_format','qc_at_grn','slow_fast_moving_items','inventory_required'
   ];
    use HasFactory;
   
}
