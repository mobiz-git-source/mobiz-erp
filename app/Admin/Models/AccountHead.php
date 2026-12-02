<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class AccountHead extends Model

{
       use SoftDeletes;
    protected $table = 'account_heads';
    protected $fillable = [
        'code', 'name', 'account_type', 'sub_type', 'classification', 'store_id', 'user_id','parent_id'
    ];
    protected $casts = ['deleted_at' => 'datetime'];

    // Define relationship for parent
    public function parent()
    {
        return $this->belongsTo(AccountHead::class, 'parent_id');
    }

    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

      // Scope for getting only Group accounts
    public function scopeGroups($query)
    {
        return $query->where('classification', 'Group');
    }
    
    // Scope for getting only Normal accounts
    public function scopeNormal($query)
    {
        return $query->where('classification', 'Normal');
    }

    public function children()
    {
        return $this->hasMany(AccountHead::class, 'parent_id', 'id');
    }

    public function childrenRecursive()
    {
        return $this->hasMany(AccountHead::class, 'parent_id', 'id')
                    ->with('childrenRecursive');
    }

    // Scope for top-level groups
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }
}
