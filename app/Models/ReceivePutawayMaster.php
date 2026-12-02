<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceivePutawayMaster extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'receive_putaway_master';
    protected $primaryKey = 'id';   // 👈 make sure your table has a column `id`
    public $incrementing = true;
    protected $keyType = 'int';
    protected $fillable = [
        'receive_asn_header_id',
        'receive_reference_no',
        'putaway_date',
        'status',
        'doc_number',
        'store_id',
        'user_id',
    ];
}
