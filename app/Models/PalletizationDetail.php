<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class PalletizationDetail extends Model
{
    use HasFactory,SoftDeletes;
     protected $table = 'palletization_details';
    protected $fillable = ['palletization_id', 'ob_reference_id', 'type', 'barcode', 'qty','store_id','user_id','ob_reference_no','item_id'];

    public function master()
    {
        return $this->belongsTo(Palletization::class, 'palletization_id');
    }

    public function obReference()
    {
        return $this->belongsTo(OutboundMaster::class, 'ob_reference_id');
    }
        public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function product()
{
    return $this->belongsTo(Product::class, 'item_id');
} 
}
