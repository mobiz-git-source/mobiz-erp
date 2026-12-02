<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreditCase extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'project_credit_id',
        'case_number',
        'description',
        'current_stage',
        'store_id',
    ];

    public function projectCredit()
    {
        return $this->belongsTo(ProjectCredit::class);
    }

    public function assignments()
    {
        return $this->hasMany(CaseAssignment::class);
    }
}
