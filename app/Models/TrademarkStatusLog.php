<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** (2026-12-05) one status change of a trademark (timeline on the trademark page) */
class TrademarkStatusLog extends Model
{
    protected $table = 'trademark_status_log';
    public $timestamps = false;
    protected $fillable = ['store_id', 'trademark_id', 'from_status', 'to_status', 'note', 'user_id', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function record(Trademark $tm, ?string $from, string $to, ?string $note = null): void
    {
        static::create(['store_id' => $tm->store_id, 'trademark_id' => $tm->id, 'from_status' => $from, 'to_status' => $to,
            'note' => $note ? mb_substr($note, 0, 500) : null, 'user_id' => auth()->id(), 'created_at' => now()]);
    }
}
