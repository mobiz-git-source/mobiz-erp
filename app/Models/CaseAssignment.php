<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CaseAssignment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'credit_case_id',
        'assigned_to_user_id',
        'assigned_to_external_id',
        'assignment_type',
        'assigned_on',
        'status',
        'remarks',
        'store_id',
    ];

    public function creditCase()
    {
        return $this->belongsTo(CreditCase::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function externalContact()
    {
        return $this->belongsTo(ExternalContact::class, 'assigned_to_external_id');
    }
}
