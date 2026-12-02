<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PayrollDocument extends Model
{
    protected $table = 'payroll_documents';
    protected $fillable = [
        'payroll_id', 'type_id', 'reference_no', 'issue_date', 'expired_date', 'status','store_id','user_id',
    ];
    use HasFactory,SoftDeletes;

    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }

    public function attachments()
{
    return $this->hasMany(PayrollDocumentAttachment::class, 'payroll_document_id');
}
}
