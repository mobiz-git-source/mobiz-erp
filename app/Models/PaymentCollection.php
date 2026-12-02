<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Models\AccountTransactions; 
use App\Http\Controllers\AccountTransactionController;

class PaymentCollection extends Model
{
    protected $table = 'sales_payment_collection';
protected $fillable = [
    'master_id',
    'customer_id',
    'goods_out_id',
    'invoice_outstanding_id',
    'amount',
    'in_date',
    'in_time',
    'collection_type',
    'bank',
    'cheque_date',
    'cheque_no',
    'voucher_no',
    'invoice_date',
    'invoice_type',
    'invoice_no',
    'user_id',
    'van_id',
    'store_id',
];    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_collection($request)
    {

        $in_date=Carbon::now()->toDatestring();
        $in_time=date('H:i:s');
        $invoice_no =  InvoiceNumber::nextInvoiceNumber('receipt_voucher',$request->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
        $total_amount=0;
         foreach($request->input('goods_out_id') as $key=>$val)
       {
                $total_amount=$total_amount+$request->input('amount')[$key];
       }
            $type= $request->collection_type;
            $master = new PaymentCollectionMaster;
            $master->customer_id=$request->customer_id;
            $master->in_date = $in_date;
            $master->in_time=$in_time;
            $master->collection_type=$request->collection_type;;
            $master->voucher_no=$invoice_no;
            $master->user_id=$request->user_id;
            $master->van_id=$request->van_id;
            $master->store_id=$request->store_id;
            $master->total_amount=$total_amount;
            if($type=='cheque')
            {
            $master->bank=$request->bank;
            $master->cheque_no=$request->cheque_no;
            $master->cheque_date=$request->cheque_date;
            }
            else{
            $master->bank='';
            $master->cheque_no='';
            $master->cheque_date='';
            }
            $master->customer_id=$request->customer_id;
            $master->save();
             
             $master=self::find($master->id);
             $sales_integration=ReceiptIntegration::create_master($master);
            
       foreach($request->input('goods_out_id') as $key=>$val)
       {
            
            $type= $request->collection_type;
            
            $detail = new self;
            $detail->master_id=$master->id;
            $detail->goods_out_id=$val;
            $detail->customer_id=$request->customer_id;
            $detail->amount=$request->input('amount')[$key];
            $detail->in_date = $in_date;
            $detail->in_time=$in_time;
            $detail->collection_type=$request->collection_type;;
            $detail->voucher_no=$invoice_no;
            $detail->user_id=$request->user_id;
            $detail->van_id=$request->van_id;
            $detail->store_id=$request->store_id;
            if($type=='cheque')
            {
            $detail->bank=$request->bank;
            $detail->cheque_no=$request->cheque_no;
            $detail->cheque_date=$request->cheque_date;
            }
            else{
            $detail->bank='';
            $detail->cheque_no='';
            $detail->cheque_date='';
            }
            $detail->customer_id=$request->customer_id;
            $detail->save();
            $GoodsOut=GoodsOut::find($val);
            $GoodsOut->receipt=$GoodsOut->receipt+$detail->amount;
            $GoodsOut->save();
            
           
       }
        // (2026-11-18) number already claimed by nextInvoiceNumber() above
           //update Account Transaction  
    

        // $request['store_id']=Auth::user()->store_id;
        // self::create($request->all());
    }
   
    // public function detail(){
    //     return $this->hasMany('App\Models\GoodsOutDetail','goods_out_id')
    //       ->join('products','products.id','=','goods_out_detail.item_id')
    //       ->join('units','units.id','=','goods_out_detail.unit')
    //       ->join('product_type','product_type.id','=','goods_out_detail.product_type')
    //       ->join('taxes','taxes.id','=','products.tax_id')->select('goods_out_detail.*','products.*','units.name as unit','taxes.percentage','product_type.name as product_type');
         
    //  }
     public function customer(){
        
       return $this->hasMany('App\Models\Customer','id','customer_id');
    }
      public function custom(){
        
               return $this->belongsTo(Customer::class, 'customer_id');

    }
      public function sales(){
       
       return $this->hasMany('App\Models\GoodsOut','id','goods_out_id')->select(['invoice_no']);
    }
         public function scopeCustomerData($query,$customer)
    {
         return $query->where('customer_id',$customer);
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }

  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
 public function goodsOut()
{
    return $this->belongsTo(GoodsOut::class, 'goods_out_id', 'id');
}
public function paymentCollectionMaster()
{
    return $this->belongsTo(PaymentCollectionMaster::class, 'master_id');
}
 
}
