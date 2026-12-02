<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContractAmendment extends Model
{
    use HasFactory;

    protected $table = 'contract_amendments';

    protected $fillable = [
        'contract_id',
        'amendment_number',
        'effective_date',
        'changed_fields',
        'remarks',
        'user_id',
        'store_id',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'changed_fields' => 'array',
    ];

    public function contract()
    {
        return $this->belongsTo(
            Contract::class,
            'contract_id'
        );
    }

    public function user()
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }
}