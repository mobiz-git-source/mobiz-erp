<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
class StockTake extends Model
{
    protected $table = 'stock_take';
    protected $fillable = ['id','van_id','user_id','in_date','in_time','invoice_no','approved_date','approved_time','approved_user','store_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_stock_take($request)
    {
      if($request->id!=0)
      {
         $master=StockTake::find($request->id);
     //     $master->status='Complete';
     //     $master->save();
      }
      else{
            $request['in_date']=Carbon::now();
            $request['in_time']=date('H:i:s');
            $invoice_no = ApiInvoiceNumber::ReturnInvoice('stock_take',$request->store_id);
            $request['invoice_no']=$invoice_no;
            $request['status']=1;
            $master=self::create($request->all());
      }
           foreach($request->input('item_id') as $key=>$val)
           {
                $detail = new StockTakeDetail;
                $detail->stock_take_id=$master->id;
                $detail->item_id=$val;
                $detail->unit=$request->input('unit')[$key];
                $detail->convert_qty=$request->input('quantity')[$key];
                $detail->quantity = $request->input('quantity')[$key];
                $detail->van_id=$request->van_id;
                $detail->user_id=$request->user_id;
                $detail->store_id=$request->store_id;
                $detail->status=1;
                $detail->save();
           }
           if($request->id === 0)
           {
            ApiInvoiceNumber::updateinvoiceNumber('stock_take',$request->store_id);

           }
           return self::find($master->id);
    }

    public static function create_stock_take_complete($request)
    {
     //  if($request->id!=0)
     //  {
         $master=StockTake::find($request->id);
         $master->status='Complete';
         $master->save();
          ApiInvoiceNumber::updateinvoiceNumber('stock_take',$request->store_id);
     //  }
     //  else{
     //     $request['in_date']=Carbon::now();
     //     $request['in_time']=date('H:i:s');
     //     $invoice_no =  ApiInvoiceNumber::ReturnInvoice('stock_take',$request->store_id);
     //     $request['invoice_no']=$invoice_no;
     //     $request['status']=1;
     //     $master=self::create($request->all());
     //  }
     

           
          //  foreach($request->input('item_id') as $key=>$val)
          //  {
          //       $detail = new StockTakeDetail;
          //       $detail->stock_take_id=$master->id;
          //       $detail->item_id=$val;
          //       $detail->unit=$request->input('unit')[$key];
          //       $detail->convert_qty=$request->input('quantity')[$key];
          //       $detail->quantity = $request->input('quantity')[$key];
          //       $detail->van_id=$request->van_id;
          //       $detail->user_id=$request->user_id;
          //       $detail->store_id=$request->store_id;
          //       $detail->status=1;
          //       $detail->save();
          //  }
     //       if($request->id!=0)
     //  {
        
     //  }
           return self::find($master->id);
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
     return $this->hasMany('App\Mobile\Models\StockTakeDetail','stock_take_id')
       ->join('products','products.id','=','stock_take_detail.item_id')
       ->join('units','units.id','=','stock_take_detail.unit')
       ->select('stock_take_detail.*','units.name as unit','products.id as product_id','products.name as product_name','products.code as product_code');
      
  }
}
