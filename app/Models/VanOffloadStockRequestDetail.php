<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class VanOffloadStockRequestDetail extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'van_offload_request_detail';
    public function returntype(){
        
        return $this->hasMany(ReturnType::class,'id','product_type');
     }
}
