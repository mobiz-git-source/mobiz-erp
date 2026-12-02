<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ReceiptIntegrationDetail extends Model
{
    protected $table = 'receipt_integration_detail';
  
    use HasFactory,SoftDeletes;
    public static function create_detail($master,$detail)
    {
      $master_create=new ReceiptIntegrationDetail;
      $master_create->receipt_id=$master->id;
      switch ($detail->invoice_type) {
          case 'salesreturn':
              $master_create->bill_type = '2';
                $master_create->bill_amount = $detail->amount;
              break;
          case 'sales':
              $master_create->bill_type = '1';
              $master_create->bill_amount = $detail->amount;
              break;
          default:
              $master_create->bill_type = '3';
              $master_create->bill_amount = $detail->amount;
              break;
      }
      $master_create->bill_date=$detail->invoice_date;
      $master_create->bill_number=$detail->invoice_no;
    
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
    
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
    
 
   
}
