<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class DmsDocumentDetail extends Model
{
    use HasFactory,SoftDeletes;
    protected $fillable = ['dms_document_id', 'file_path'];

    public function document()
    {
        return $this->belongsTo(DmsDocuments::class, 'dms_document_id');
    }
}
