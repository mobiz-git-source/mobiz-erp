<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** (2026-12-05) one renewal reminder sent to a client (email, whatsapp, auto-email) */
class TrademarkReminder extends Model
{
    protected $table = 'trademark_reminders';
    public $timestamps = false;
    protected $fillable = ['store_id', 'trademark_id', 'channel', 'days_before', 'sent_to', 'user_id', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class, 'user_id'); }
}
