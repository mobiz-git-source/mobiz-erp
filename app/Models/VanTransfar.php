<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\SystemCounter;

class VanTransfar extends Model
{
    protected $table = 'van_transfar';
    protected $fillable = ['id','from_van_id','to_van_id','user_id','in_date','in_time','invoice_no','approved_date','approved_time','approved_user','store_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_van_transfar($request)
    {
            $request['in_date']=Carbon::now();
            $request['in_time']=date('H:i:s');
            $max=self::max('id');
            $invoice_no =  InvoiceNumber::nextInvoiceNumber('van_transfar',$request->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
            $request['invoice_no']=$invoice_no;
            $request['status']=1;
            $master=self::create($request->all());
           $group_no = SystemCounter::next('stock_transaction_group');
            $group_no += 1;
            
           foreach($request->input('item_id') as $key=>$val)
           {
                $detail = new VanTransfarDetail;
                $detail->van_transfar_id=$master->id;
                $detail->item_id=$val;
                $detail->unit=$request->input('unit')[$key];
                $detail->convert_qty=$request->input('quantity')[$key];
                $detail->quantity = $request->input('quantity')[$key];
                $detail->from_van_id=$request->from_van_id;
                $detail->to_van_id=$request->to_van_id;
                $detail->user_id=$request->user_id;
                $detail->store_id=$request->store_id;
                $detail->status=1;
                $detail->save();
           }
           // (2026-11-18) number already claimed by nextInvoiceNumber() above
           return self::find($master->id);
    }
 
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'DESC');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopePending($query)
    {
         return $query->where('status',1);
    }
    public function scopeApproved($query)
    {
         return $query->where('status',2)->orderBy('id', 'DESC');
    }
    public function scopeVan($query,$van)
    {
         return $query->where('from_van_id',$van);
    }
    public function scopeToVan($query,$van)
    {
         return $query->where('to_van_id',$van);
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
     return $this->hasMany('App\Models\VanTransfarDetail','van_transfar_id')
       ->join('products','products.id','=','van_transfar_detail.item_id')
       ->join('units','units.id','=','van_transfar_detail.unit')
       ->select('van_transfar_detail.*','units.name as unit','products.id as product_id','products.name as product_name','products.code as product_code');
      
  }
  public function fromvan(){
        
     return $this->hasMany(Van::class,'id','from_van_id');
  }
  public function tovan(){
        
     return $this->hasMany(Van::class,'id','to_van_id');
  }
 
  
  public function scopeVanFilter($query,$value)
    {
      
          return $query->where(function($query)use ($value) {
                            if ($value) {
                                $query->where('van_id', $value);
                            }
                             });
    }

      public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('in_date', [$from_date, $to_date]);
                           }
                            });
   } 
 
}
