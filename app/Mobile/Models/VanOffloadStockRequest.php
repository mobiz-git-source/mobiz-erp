<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
class VanOffloadStockRequest extends Model
{
    protected $table = 'van_offload_request';
    protected $fillable = ['id','van_id','user_id','in_date','in_time','invoice_no','approved_date','approved_time','approved_user','store_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_van_request($request)
    {
            $request['in_date']=Carbon::now();
            $request['in_time']=date('H:i:s');
            $max=self::max('id');
            $invoice_no =  ApiInvoiceNumber::ReturnInvoice('Offload_request',$request->store_id);
            $request['invoice_no']=$invoice_no;
            $request['status']=1;
            $master=self::create($request->all());
           $group_no = APISystemCounter::next('stock_transaction_group');
          //   $van_integration=VanOffloadRequestIntegration::create_integration($invoice_no,$request->store_id,$request->van_id);
            
     //        $results = GoodsOutReturnDetailApi::Store($request->store_id)->Van($request->van_id)->InVan()->orderBy('id','desc')->get();
     //         foreach($results as $res)
     //       {
     //           $returnType=ReturnType::find($res->product_type);
     //            $detail_return = new VanOffloadStockRequestDetail;
     //            $detail_return->van_request_id=$master->id;
     //            $detail_return->item_id=$res->item_id;
     //            $detail_return->return_type=$res->product_type;
     //            $detail_return->product_type=$returnType->name;
     //            $detail_return->goods_return_id=$res->goods_out_id;
     //            $detail_return->unit=$res->unit;
     //            $detail_return->convert_qty=$res->quantity;
     //            $detail_return->quantity = $res->quantity;
     //            $detail_return->van_id=$request->van_id;
     //            $detail_return->user_id=$request->user_id;
     //            $detail_return->store_id=$request->store_id;
     //            $detail_return->offload_type='return';
     //            $detail_return->status=1;
     //            $detail_return->save();
                
     //            $return_changing=GoodsOutReturnDetailApi::find($res->id);
     //            $return_changing->in_van=1;
     //            $return_changing->save();
     //           // VanOffloadRequestDetailIntegration::create_detail($detail_return,$van_integration->id);
     //       }
     //       $results_change = GoodsOutChangeDetail::Store($request->store_id)->Van($request->van_id)->InVan()->orderBy('id','desc')->get();
     //       foreach($results_change as $res)
     //     {
     //          $detail_return = new VanOffloadStockRequestDetail;
     //          $detail_return->van_request_id=$master->id;
     //          $detail_return->item_id=$res->item_id;
     //          $detail_return->return_type=$res->product_type;
     //          $detail_return->product_type='Change';
     //          $detail_return->goods_return_id=$res->goods_out_id;
     //          $detail_return->unit=$res->unit;
     //          $detail_return->convert_qty=$res->quantity;
     //          $detail_return->quantity = $res->quantity;
     //          $detail_return->van_id=$request->van_id;
     //          $detail_return->user_id=$request->user_id;
     //          $detail_return->store_id=$request->store_id;
     //          $detail_return->offload_type='sales-change';
     //          $detail_return->status=1;
     //          $detail_return->save();
              
     //          $return_changing=GoodsOutChangeDetail::find($res->id);
     //          $return_changing->in_van=1;
     //          $return_changing->save();
     //           //  VanOffloadRequestDetailIntegration::create_detail($detail_return,$van_integration->id);
     //     }
           foreach($request->input('item_id') as $key=>$val)
           {
            //   $product_detail= ProductDetail::where('product_id','=',$val)->where('unit',$request->input('unit')[$key])->first();
                $returnType=ReturnType::find($request->input('return_type')[$key]);
                $detail = new VanOffloadStockRequestDetail;
                $detail->van_request_id=$master->id;
                $detail->item_id=$val;
                $detail->return_type=$request->input('return_type')[$key];
                $detail->product_type=$returnType->name;
                $detail->goods_return_id=$request->input('goods_return_id')[$key];
                $detail->unit=$request->input('unit')[$key];
                $detail->convert_qty=$request->input('quantity')[$key];
                $detail->quantity = $request->input('quantity')[$key];
                $detail->van_id=$request->van_id;
                $detail->user_id=$request->user_id;
                $detail->store_id=$request->store_id;
                $detail->offload_type='normal';
                $detail->status=1;
                $detail->save();
               //    VanOffloadRequestDetailIntegration::create_detail($detail,$van_integration->id);
           }
           ApiInvoiceNumber::updateinvoiceNumber('Offload_request',$request->store_id);
           return self::find($master->id);
    }
    public static function update_van($request,$van)
    {
        $van->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'DESC');
    }
    public function scopeStore($query,$store_id)
    {
         return $query->where('store_id',$store_id);
    }
    public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
  public function approveduser(){
     
     return $this->hasMany(User::class,'id','approved_user');
  }
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function detail(){
     return $this->hasMany('App\Mobile\Models\VanOffloadStockRequestDetail','van_request_id')
       ->join('products','products.id','=','van_offload_request_detail.item_id')
       ->join('units','units.id','=','van_offload_request_detail.unit')
       ->select('van_offload_request_detail.*','units.name as unit','products.id as product_id','products.name as product_name','products.code as product_code');
      
  }
}
