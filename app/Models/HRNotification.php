<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class HRNotification extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'hr_notifications';

    protected $fillable = [
        'title',
        'message',
        'type',
        'priority',
        'attachment_path',
        'attachment_name',
        'attachment_size',
        'target_type',
        'store_id',
        'created_by',
        'user_id'
    ]; 

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function recipients()
    {
        return $this->hasMany(HRNotificationRecipient::class, 'notification_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getPriorityBadgeAttribute()
    {
        return match($this->priority) {
            'Urgent' => 'danger',
            'Important' => 'warning',
            default => 'info'
        };
    }
      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}