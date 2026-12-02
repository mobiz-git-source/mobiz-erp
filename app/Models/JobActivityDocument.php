<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class JobActivityDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'job_activity_documents';

    protected $fillable = [
        'store_id',
        'user_id',
        'job_activity_id',
         'document_type',
        'document_name',
        'uploaded_by',
        'uploaded_at',
        'file_path',
        'remarks'
    ];

    /* ================= RELATIONSHIPS ================= */
    public function activity()
    {
        return $this->belongsTo(JobActivity::class, 'job_activity_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /* ================= SCOPES ================= */
    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
}
