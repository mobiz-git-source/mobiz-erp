<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PayrollDocumentAttachment extends Model
{
    protected $table = 'payroll_document_attachments';
    protected $fillable = [
        'payroll_id', 'payroll_document_id','file_path','store_id','user_id',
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
}
