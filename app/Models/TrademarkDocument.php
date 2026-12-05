<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** (2026-12-05) a document kept on a trademark (certificate, POA, filing receipt ...); files in storage/app/trademark-docs */
class TrademarkDocument extends Model
{
    use SoftDeletes;
    protected $table = 'trademark_documents';
    protected $fillable = ['store_id', 'trademark_id', 'doc_type', 'title', 'file_name', 'original_name', 'size_bytes', 'expiry_date', 'shared', 'uploaded_by'];
    protected $casts = ['expiry_date' => 'date', 'shared' => 'boolean'];

    public const TYPES = ['Registration certificate', 'Power of attorney', 'Filing receipt', 'Publication', 'Examination report', 'Search report', 'Logo / artwork', 'Invoice / receipt', 'Correspondence', 'Other'];

    public function trademark() { return $this->belongsTo(Trademark::class, 'trademark_id'); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }

    public function path(): string { return storage_path('app/trademark-docs/' . $this->store_id . '/' . $this->file_name); }

    public function getSizeTextAttribute(): string
    {
        $b = (int) $this->size_bytes;
        return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, (int) round($b / 1024)) . ' KB';
    }

    public function getIconAttribute(): string
    {
        $e = strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION));
        return match (true) { $e === 'pdf' => 'mdi-file-pdf-box', in_array($e, ['jpg', 'jpeg', 'png', 'webp', 'gif']) => 'mdi-file-image-outline',
            in_array($e, ['doc', 'docx']) => 'mdi-file-word-outline', in_array($e, ['xls', 'xlsx', 'csv']) => 'mdi-file-excel-outline', default => 'mdi-file-outline' };
    }
}
