<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class XactClosingStock extends Model
{
    protected $table = 'xact_closing_stocks';
    protected $fillable = ['id','BranchId','BranchCode','ProductId', 'ProductUnitId','ProductCode','ProductName','UOM','StockQty','StockPrice','StockValue'];
    use HasFactory;
}
