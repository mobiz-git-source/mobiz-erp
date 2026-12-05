<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** (2026-12-05) the client's online answer to a proposal (accept / decline), with who, when and from where */
class QuotationResponse extends Model
{
    protected $table = 'quotation_responses';
    public $timestamps = false;
    protected $fillable = ['store_id', 'quotation_id', 'customer_id', 'decision', 'name', 'note', 'ip', 'user_agent', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];
}
