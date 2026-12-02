<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityChequeAudit extends Model
{
    protected $table = 'security_cheque_audits';

    public $timestamps = false;

    protected $fillable = [
        'security_cheque_id',
        'action',
        'field_name',
        'old_value',
        'new_value',
        'user_id',
        'store_id',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function securityCheque()
    {
        return $this->belongsTo(
            SecurityCheque::class,
            'security_cheque_id'
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}