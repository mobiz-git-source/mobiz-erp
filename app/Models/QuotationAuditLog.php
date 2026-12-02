<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuotationAuditLog extends Model
{
    protected $fillable = [
        'quotation_id',
        'user_id',
        'store_id',
        'field_name',
        'old_value',
        'new_value',
    ];

    public function user()
{
    return $this->belongsTo(User::class);
}
}
