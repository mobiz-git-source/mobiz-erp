<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class PicklistPickingDetail extends Model
{
     use HasFactory,SoftDeletes;

     protected $table = 'picklist_picking_detail';

    protected $fillable = [
        'picklist_id',
        'picklist_detail_id',
        'product_id',
        'unit_id',
        'qty',
        'expiry',
        'batch',
        'user_id',
        'store_id'
    ];
      public function product()
    {
        return $this->belongsTo(Product::class, 'product_id')
                    ->select('id','name','code'); // Only these fields
    }

    // In PicklistPickingDetail model
public function unit()
{
    return $this->belongsTo(Unit::class, 'unit_id') ->select('id','name',);
}


}
