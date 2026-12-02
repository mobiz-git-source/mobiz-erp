<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class WmsPicklistMaster extends Model
{
       use HasFactory,SoftDeletes;
         protected $table = 'wms_picklist_master';
        protected $fillable = ['id','outbound_master_id','user_id','store_id'];    
       
     public function details()
    {
        return $this->hasMany(WmsPicklistDetail::class, 'picklist_master_id');
    }
    public function outboundMaster()
    {
        return $this->belongsTo(OutboundMaster::class, 'outbound_master_id');
    } 
}
