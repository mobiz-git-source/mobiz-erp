<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceivePutawayDetail extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'receive_putaway_detail';

    protected $fillable = [
        'putaway_master_id',
        'receive_asn_detail_id',
        'item_id',
        'receive_qty',
        'putaway_qty',
        'balance_qty',
        'qty',
        'bin_id',
        'store_id',
        'user_id',
    ];

    public function bin()
    {
        return $this->belongsTo(Warehouse::class, 'bin_id')->with('parent');
    }                            
}

