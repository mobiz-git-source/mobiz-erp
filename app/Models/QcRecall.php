<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class QcRecall extends Model
{
    use SoftDeletes;

    protected $table = 'qc_recalls';

    protected $guarded = ['id'];

    protected $casts = [
        'snapshot'     => 'array',
        'recall_date'  => 'date',
        'started_at'   => 'datetime',
        'ended_at'     => 'datetime',
        'recovery_pct' => 'float',
    ];

    public function lines()
    {
        return $this->hasMany(QcRecallLine::class, 'recall_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Same convention as the rest of the app: ->Store() limits to the user's store. */
    public function scopeStore($query)
    {
        return $query->where($this->getTable() . '.store_id', Auth::user()->store_id);
    }

    public function isOpen(): bool
    {
        return $this->status === 'Open';
    }

    /** Minutes from start to end (or to now while open). */
    public function durationMinutes(): ?int
    {
        if (!$this->started_at) return null;
        $end = $this->ended_at ?: now();
        return max(0, (int) $this->started_at->c2DiffInMinutes($end));
    }

    public function durationLabel(): string
    {
        $m = $this->durationMinutes();
        if ($m === null) return '-';
        $h = intdiv($m, 60);
        return ($h ? $h . 'h ' : '') . ($m % 60) . 'm';
    }

    public function withinTwoHours(): ?bool
    {
        $m = $this->durationMinutes();
        return $m === null || !$this->ended_at ? null : $m <= 120;
    }
}
