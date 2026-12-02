<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Auth;


class PLSection extends Model
{
    use SoftDeletes;

    protected $table = 'pl_sections';
    
    protected $fillable = [
        'parent_id',
        'title',
        'type',
        'sequence',
        'formula',
        'store_id'
    ];

    protected $casts = [
       
        'parent_id' => 'integer',
        'store_id' => 'integer'
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(PLSection::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(PLSection::class, 'parent_id')->orderBy('sequence');
    }

    public function gl_links(): HasMany
    {
        return $this->hasMany(PLSectionGLLink::class, 'pl_section_id');
    }

    public function gl_accounts(): BelongsToMany
    {
        return $this->belongsToMany(AccountHead::class, 'pl_section_gl_links', 'pl_section_id', 'gl_id')
            ->withPivot('effect')
            ->withTimestamps();
    }

    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }

    public function formulaChild()
{
    return $this->hasOne(PLSection::class, 'parent_id')->where('type', 'formula');
}

  public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
public function glLinks()
{
    return $this->hasMany(PLSectionGLLink::class, 'pl_section_id');
}





}