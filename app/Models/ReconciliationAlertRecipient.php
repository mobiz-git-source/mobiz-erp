<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReconciliationAlertRecipient extends Model
{
    protected $fillable = ['email', 'name', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
