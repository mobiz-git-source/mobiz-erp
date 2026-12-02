<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class WmsPicklistDetail extends Model
{
    use HasFactory,SoftDeletes;
      protected $table = 'wms_picklist_detail';
      protected $fillable = ['id','picklist_master_id',
      'user_id','store_id',
      'outbound_detail_id','bin_id',
      'item_id','qty',
      'coo','be_number',
      'serial_barcode','batch','expiry','pallet_id'

    ];    
      
    public function item()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }
}
