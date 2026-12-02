<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContractAttachment extends Model
{
    use HasFactory;

    protected $table = 'contract_attachments';

    protected $fillable = [
        'contract_id',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
        'uploaded_by',
        'store_id',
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
            'uploaded_by'
        );
    }
}