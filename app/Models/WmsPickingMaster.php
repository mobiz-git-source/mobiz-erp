<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class WmsPickingMaster extends Model
{
       use HasFactory,SoftDeletes;
         protected $table = 'wms_picking_master';
        protected $fillable = ['id','picklist_master_id','user_id','store_id','status'];    
       
     public function details()
    {
        return $this->hasMany(WmsPickingDetail::class, 'picking_master_id');
    }
}
