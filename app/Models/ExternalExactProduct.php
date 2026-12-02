<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExternalExactProduct extends Model
{
    protected $table = 'external_exact_product';
    protected $fillable = [
     'id',
     'store_code',
     'ProductId',
     'ProductUnitId',
     'ProductCode',
     'ProductName',
     'ProductNameArabic',
     'UOM',
     'ConvertValue',
     'Barcode',
     'IsInternal',
     'IsActive',
     'Packing',
     'IsBaseUom',
     'InvTypeId',
     'InvType',
     'Department',
     'Group',
     'Category',
     'Brand',
     'BranchCode',
     'Branch',
     'TaxPercent',
     'SalePrice',
     'SaleTaxPrice',
     'NetSalePrice',
     'ProductUpTime',
     'ProductUnitUpTime',
     'BarcodeUpTime',
     'ProductBranchUpTime',
 ];
    use HasFactory,SoftDeletes;
    public static function create_product($request)
    {
   
       return self::create($request->all());
    }
  
     public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
  
    public function scopeSynchData($query,$store)
    {
         return $query->where('sync_data',1);
    }
     public function scopeStore($query,$store)
    {
         return $query->where('store_code',$store);
    }
    
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
}
