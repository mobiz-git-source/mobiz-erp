<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class BankMaster extends Model
{
    use HasFactory;

    protected $table = 'bank_master';

    protected $fillable = [
        'code',
        'bank_name',
        'currency',
        'type',
        'gl',
        'store_id',
        'user_id',
        'account_no',
        'account_name'
    ];
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function account()
    {
        return $this->belongsTo(AccountHeadApi::class, 'gl');
    }
}
