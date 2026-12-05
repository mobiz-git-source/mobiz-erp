<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** (2026-12-05) a proposal emailed to the client; token for the open-tracking pixel */
class QuotationSend extends Model
{
    protected $table = 'quotation_sends';
    protected $fillable = ['store_id', 'quotation_id', 'token', 'sent_to', 'subject', 'user_id', 'open_count', 'first_opened_at', 'last_opened_at'];
    protected $casts = ['first_opened_at' => 'datetime', 'last_opened_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class, 'user_id'); }
}
