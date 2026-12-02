<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssetsMaster extends Model
{
    protected $table = 'assets_master';

    protected $fillable = [
        'name',
        'description',
        'original_value',
        'life_cycle_value',
        'life_cycle_type',
        'residual_value',
        'acquisition_date',
        'depreciation_method',
        'posting_period',
        'duration',
        'depreciation_rate',
        'accumulated_account',
        'expense_account',
        'store_id',
        'user_id',
        'purchase_reference',
        'accumulated_depreciation',
        'net_book_value',
        'remaining_life_cycle',
         'loss_account' ,
         'gain_account',
         'status',
         'sale_date',
         'sale_amount',
         'vat_amount',
         'sale_type',
         'disposal_reason',
         'customer_id',
         'bank_account_id',
         'gain_amount',
         'loss_amount',
          'disposal_difference',
           'accumulated_depreciation',
            'net_book_value',
            'code'

    ];
        use HasFactory,SoftDeletes;


        public function scopeStore($query)
        {
             return $query->where('store_id',Auth::user()->store_id);
        }

        public function accumulatedAccount()
{
    return $this->belongsTo(AccountHead::class, 'accumulated_account');
}

public function expenseAccount()
{
    return $this->belongsTo(AccountHead::class, 'expense_account');
}
 public function gainAccount()
    {
        return $this->belongsTo(AccountHead::class, 'gain_account');
    }
    
    public function lossAccount()
    {
        return $this->belongsTo(AccountHead::class, 'loss_account');
    }


     public function bankAccount()
    {
        return $this->belongsTo(BankMaster::class, 'bank_account_id'); // or BankMaster
    }
   public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
    
   
   


}
