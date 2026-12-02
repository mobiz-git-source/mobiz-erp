<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class AccountHeadApi extends Model
{
     protected $table = 'account_heads';
    protected $fillable = [
        'code', 'name', 'account_type', 'classification', 'store_id', 'user_id','parent_id'
    ];
    protected $casts = ['deleted_at' => 'datetime'];

    // Define relationship for parent
    public function parent()
    {
        return $this->belongsTo(AccountHeadApi::class, 'parent_id');
    }

    // Define relationship for children
    public function children()
    {
        return $this->hasMany(AccountHeadApi::class, 'parent_id');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
