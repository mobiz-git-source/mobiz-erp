<?php

namespace App\Models;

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
   
    public static function update_van($request,$van)
    {
        $van->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'DESC');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopeVan($query,$value)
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
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
  public function approveduser(){
     
     return $this->hasMany(User::class,'id','approved_user');
  }
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
    public function scopePending($query)
    {
         return $query->where('status',1);
    }
  public function detail(){
     return $this->hasMany('App\Models\VanOffloadStockRequestDetail','van_request_id')
       ->join('products','products.id','=','van_offload_request_detail.item_id')
       ->join('units','units.id','=','van_offload_request_detail.unit')
       ->select('van_offload_request_detail.*','units.name as unit','products.id as product_id','products.name as product_name','products.code as product_code');
      
  }

   public function vanname()
    {
        return $this->belongsTo(Van::class, 'van_id');
    }

     public function username()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
