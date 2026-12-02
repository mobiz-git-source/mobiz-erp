<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class WmsPackingMaster extends Model
{
       use HasFactory,SoftDeletes;
         protected $table = 'wms_packing_master';
        protected $fillable = ['id','invoice_no','picklist_master_id','picking_master_id','store_id','user_id','packing_status','status'];    
       
     public function details()
    {
        return $this->hasMany(WmsPackingDetail::class, 'packing_master_id');
    }

     public function pickingMaster()
    {
        return $this->belongsTo(WmsPickingMaster::class, 'picking_master_id');
    }

    public function picklistMaster()
    {
        return $this->belongsTo(WmsPicklistMaster::class, 'picklist_master_id');
    }
}
