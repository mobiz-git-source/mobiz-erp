<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class CustomerDelivery extends Model
{
    protected $table = 'customer_delivery';
    protected $fillable = ['id', 'customer_id','in_date','in_time','invoice_no','user_id','goods_out_id','received_by','remarks','signature','store_id'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_customer_delivery($request)
    {
        $request['in_date']=Carbon::now()->toDatestring();
        $request['in_time']=date('H:i:s');
        $request['status']=1;
   
        // Decode the Base64 string

        if($request->hasFile('signature')){
            $docu = $request->file('signature');
            
           $i='0';
           $randomId       =   rand(1,99999);
           $i++;
           
            $fileOriginalName = $docu->getClientOriginalExtension();
           $fileNewName =$randomId.$i = time() .'.'. $fileOriginalName;
            $destinationPath = 'uploads/delivery';
           $docu->move($destinationPath, $fileNewName, 'public'); 
         
       }
       else{
        $fileNewName='default.jpg';
       }

    //    $request['signature']='default.jpg';
       $invoiceNoDetail = '';
       $master =new  self;
       $master->customer_id=$request->customer_id;
       $master->in_date=Carbon::now()->toDatestring();
       $master->in_time=date('H:i:s');
       $master->invoice_no='';
       $master->user_id=$request->user_id;
       $master->received_by=$request->received_by;
       $master->remarks=$request->remarks;
       $master->store_id=$request->store_id;
       $master->signature=$fileNewName;
       $master->save();
       foreach ($request->input('goods_out_id') as $key => $val) {
           $id = $request->input('goods_out_id')[$key];
           $invoice_no = $request->input('invoice_no')[$key];
        //     $sales = GoodsOutOrderApi::find($id);
        //    $sales->deliverd =1;
        //    $sales->save();

           $results=DeliveryNote::where('so_id',$id)
           ->where('deliverd',0)->first();
           $results->deliverd=1;
           $results->save();

           CustomerDeliveryDetail::create_customer_delivery_detail($master->id,$id,$invoice_no,$request->store_id);
           $invoiceNoDetail .= ',' . $invoice_no;
       }
       $invoice_no = ltrim($invoiceNoDetail, ',');
       $masterData =self::find($master->id);
       $masterData->invoice_no=$invoice_no;
       $masterData->save();
        return $masterData;
    }
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
}
