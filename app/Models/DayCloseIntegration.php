<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class DayCloseIntegration extends Model
{
    protected $table = 'dayclose_integration';
    use HasFactory,SoftDeletes;
//     protected $dateFormat = 'Y-m-d';
    public static function create_master($master)
    {
        
     //    $store=Store::find($master->store_id);
     //    $expmaster=DayClose::find($master->expense_id);
     //    $user=User::find($master->user_id);
        
     //  $master_create=new ExpenseIntegration;
     //  $master_create->store_code=$store->code;
     //  $master_create->salesman=$user->name;
     //  $master_create->date=$master->in_date;
     //  $master_create->voucher_number=$master->invoice_no;
     //  $master_create->expense_type=$expmaster->name;
     //  $master_create->amount=$master->amount;
     //  $master_create->vat=$master->vat_amount;
     //  $master_create->total=$master->total_amount;
     //  $master_create->remarks=$master->description;
     //  $master_create->save();
      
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
    
     public function scopeDate($query,$date)
    {
         return $query->where('date',$date);
    }
    
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
 
}
