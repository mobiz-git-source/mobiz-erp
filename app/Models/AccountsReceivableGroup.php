<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class AccountsReceivableGroup extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'accounts_receivable_group';

    protected $fillable = [
        'customer_id',
        'account_id',
        'store_id',
        'user_id'
    ];
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
    public function account()
    {
        return $this->belongsTo(AccountHead::class, 'account_id');
    }
}
