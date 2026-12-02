<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExternalContact extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'contact_info',
        'contact_type',
        'store_id',
    ];

    public function assignments()
    {
        return $this->hasMany(CaseAssignment::class, 'assigned_to_external_id');
    }
}
