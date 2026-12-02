<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QcRecallLine extends Model
{
    protected $table = 'qc_recall_lines';

    protected $guarded = ['id'];

    protected $casts = [
        'delivery_date'   => 'date',
        'contacted_at'    => 'datetime',
        'qty_distributed' => 'float',
        'qty_recovered'   => 'float',
        'stale'           => 'boolean',
    ];

    public const STATUSES = ['Pending', 'Contacted', 'Recovered', 'Not reachable'];

    public function recall()
    {
        return $this->belongsTo(QcRecall::class, 'recall_id');
    }
}
