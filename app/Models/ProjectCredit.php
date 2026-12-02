<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectCredit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'project_id',
        'credit_amount',
        'due_date',
        'paid_amount',
        'status',
        'store_id',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function creditCases()
    {
        return $this->hasMany(CreditCase::class);
    }
}
