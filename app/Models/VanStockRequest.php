<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
class VanStockRequest extends Model
{
    protected $table = 'van_request';
    protected $fillable = ['id','van_id','user_id','in_date','in_time','invoice_no','approved_date','approved_time','approved_user','store_id','status'];
    use HasFactory,SoftDeletes;
  

    
    public static function update_van($request,$van)
    {
        $van->update($request->all());
    }
    public function scopePending($query)
    {
         return $query->where('status',1);
    }
    public function scopeApproved($query)
    {
         return $query->where('status',2)->orderBy('id', 'DESC');
    }
    public function scopeComplete($query)
    {
         return $query->where('status',3)->orderBy('id', 'DESC');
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
    public function fromLocation()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }
    public function toLocation()
    {
        return $this->belongsTo(Van::class, 'van_id');
    }
public function detail()
{
    return $this->hasMany('App\Models\VanStockRequestDetail', 'van_request_id')
        ->join('products', 'products.id', '=', 'van_request_detail.item_id')
        ->join('units', 'units.id', '=', 'van_request_detail.unit')
        ->select(
            'van_request_detail.*',
            'units.name as unit_name',
            'units.id as unit_id',
            'products.id as product_id',
            'products.name as product_name',
            'products.serial_barcode_required'
        );
}
}
