<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class AccountsHeadType extends Model
{
    protected $table = 'account_subtypes';
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
