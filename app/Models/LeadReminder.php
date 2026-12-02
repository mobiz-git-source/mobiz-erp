<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadReminder extends Model
{
    use HasFactory;
         protected $table = 'lead_reminders';

    protected $fillable = [
        'lead_id',
        'title',
        'message',
        'user_id',
        'store_id',
        'is_read'
    ];
}
