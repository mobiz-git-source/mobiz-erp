<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;


class PLSectionGLLink extends Model
{
    use SoftDeletes;

    protected $table = 'pl_section_gl_links';
    
    protected $fillable = [
        'pl_section_id',
        'gl_id',
        'effect',
        'store_id'
    ];

    protected $casts = [
        'pl_section_id' => 'integer',
        'gl_id' => 'integer',
        'store_id' => 'integer'
    ];

    public function pl_section(): BelongsTo
    {
        return $this->belongsTo(PLSection::class, 'pl_section_id');
    }

    public function gl_account(): BelongsTo
    {
        return $this->belongsTo(AccountHead::class, 'gl_id');
    }
      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}