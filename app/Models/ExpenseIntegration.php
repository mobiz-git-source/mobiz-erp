<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Models\Store;
use App\Models\ExpenseMaster;
use App\Models\User;
use App\Models\BankMaster;

class ExpenseIntegration extends Model
{
    protected $table = 'expense_integration';
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_master($master)
    {
        
        $store=Store::find($master->store_id);
        $expmaster=ExpenseMaster::find($master->expense_id);
        $user=User::find($master->user_id);
        $bank = ''; // Initialize bank as empty

        if ($master->bank_id) {
            $bankMaster = BankMaster::find($master->bank_id);
            if ($bankMaster) {
                $bank = $bankMaster->code;
            }
        }
      $master_create=new ExpenseIntegration;
      $master_create->store_code=$store->code ?? '';
      $master_create->salesman=$user->name ?? '';
      $master_create->bank=$bank;
      $master_create->type='Salesman';
      $master_create->date=$master->in_date;
      $master_create->voucher_number=$master->invoice_no;
      $master_create->expense_type=$expmaster->name ?? '';
      $master_create->amount=$master->amount;
      $master_create->vat=$master->vat_amount;
      $master_create->total=$master->total_amount;
      $master_create->remarks=$master->description;
      $master_create->save();
      
    }
    public static function create_master_payment($master)
    {
        
        $store=Store::find($master->store_id);
        $expmaster=ExpenseMaster::find($master->expense_id);
        $user=User::find($master->user_id);
        $bank = ''; // Initialize bank as empty

        if ($master->bank_id) {
            $bankMaster = BankMaster::find($master->bank_id);
            if ($bankMaster) {
                $bank = $bankMaster->code;
            }
        }
      $master_create=new ExpenseIntegration;
      $master_create->store_code=$store->code ?? '';
      $master_create->salesman=$user->name ?? '';
      $master_create->bank=$bank;
      $master_create->type='General';
      $master_create->date=Carbon::parse($master->in_date)->format('d-m-Y');
      $master_create->voucher_number=$master->invoice_no;
      $master_create->expense_type=$expmaster->name ?? '';
      $master_create->amount=$master->amount;
      $master_create->vat=$master->vat_amount;
      $master_create->total=$master->total_amount;
      $master_create->remarks=$master->description;
      $master_create->save();
      
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
  
    public function scopeSynchData($query,$store)
    {
         return $query->where('sync_data',1);
    }
     public function scopeStore($query,$store)
    {
         return $query->where('store_code',$store);
    }
    
public function scopeDate($query, $date)
{
    if ($date) {
        $date = \Carbon\Carbon::createFromFormat('d-m-Y', $date)->format('Y-m-d');
    }

    return $query->whereDate('date', $date);
}
    
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
 
}
