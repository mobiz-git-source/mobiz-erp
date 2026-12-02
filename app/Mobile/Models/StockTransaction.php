<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class StockTransaction extends Model
{
    protected $table = 'stock_transactions';
    protected $fillable = ['id','group_no', 'in_date','in_time','item_id','in_qty','out_qty','converted_in_qty','converted_out_qty','invoice_number','transaction_id','transaction_type','description','user_id','van_id','unit','store_id',];
    use HasFactory,SoftDeletes;

      public function products(){
        
        return $this->hasMany(Product::class,'id','item_id')->select(['id','code','name']);
     }
     public function units(){
        return $this->hasMany(Unit::class,'id','unit')->select(['id','name']);
     }
      public function scopeStore($query,$store_id)
    {
         return $query->where('store_id',$store_id);
    }
     public function scopeVan($query,$value)
     {    return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('stock_transactions.van_id', $value);
        }
         });
     }
      public static function stocksave($group_no, $item_id,$unit,$in_qty, $out_qty, $converted_in_qty, $converted_out_qty, $invoice_number, $transaction_id , $transaction_type,$description,$user_id,$van_id)
      {
           try {  
            $stock_transactions = new self;
            $stock_transactions->in_date =Carbon::now()->toDateString();
            $stock_transactions->in_time=date('H:i:s');
            $stock_transactions->group_no = $group_no;
            $stock_transactions->item_id = $item_id;
            $stock_transactions->unit =$unit;
            $stock_transactions->in_qty = $in_qty;
            $stock_transactions->out_qty = $out_qty;
            $stock_transactions->converted_in_qty = $converted_in_qty;
            $stock_transactions->converted_out_qty = $converted_out_qty;
            $stock_transactions->invoice_number = $invoice_number;
            $stock_transactions->transaction_id = $transaction_id;
            $stock_transactions->transaction_type = $transaction_type;
            $stock_transactions->description =$description;
            $stock_transactions->user_id =$user_id;
            $stock_transactions->van_id =$van_id;
            $stock_transactions->save();
     } catch (\Exception $e) {

     return $e->getMessage();
        }
      
      }
     
}
