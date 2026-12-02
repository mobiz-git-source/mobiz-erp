<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;


class NotificationRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'store_id','user_id','module','stage','notify_type','notify_ref',
        'channel','message_template','escalation_enabled','escalation_after_hours',
        'escalate_to_type','escalate_to_ref','reminder_enabled','reminder_interval_hours','is_active'
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->store_id = Auth::user()->store_id;
            $model->user_id  = Auth::id();
        });
    }
}
