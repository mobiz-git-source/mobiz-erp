<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;


class WMSstocktransaction extends Model 

{ use HasFactory,SoftDeletes;
     protected $table = 'wms_stock_transations';
       protected $fillable = [
        'id','group_no','receive_reference_no',
        'in_date','in_time','item_id','in_qty','out_qty','booked_qty',
        'converted_in_qty','converted_out_qty',
        'invoice_number','transaction_id','transaction_type',
        'description','user_id','bin_id','store_id', 'coo',
        'currency',
        'price',
        'serial_no',
        'pallet_id',
        'unit_weight',
        'unit_volume',
        'be_number',
        'length',
        'width',
        'height',
        'storage_basis',
        'serial_barcode',
        'batch',
        'expiry',
        'damage_remarks',
        'excess_flag',
        'warehouse_id',
        'unit',
        'gross_weight',
        'package_type_id',
        'damage_flag',
        'damage_qty',

    ];    
       
  public function bin()
    {
        return $this->belongsTo(Warehouse::class, 'bin_id');
    }

    public function scopeStore($query)
{
    return $query->where('wms_stock_transations.store_id', Auth::user()->store_id);
}


        public function scopeUserData($query, $user_id)
{
    if (!empty($user_id) && $user_id > 0) {
        return $query->where('user_id', $user_id);
    }
    return $query;
}

     public function products(){
        
        return $this->hasMany(Product::class,'id','item_id')->select(['id','code','name']);
     }
     public function units(){
        return $this->hasMany(Unit::class,'id','unit')->select(['id','name']);
     }
        public function van(){
        return $this->hasMany(Van::class,'id','van_id')->select(['id','name']);
     }

     
       




    public static function getAvailableStock($productId, $binId, $unit = null, $batch = null, $expiry = null)
    {
        $query = self::where('item_id', $productId)
            ->where('bin_id', $binId);

        if ($unit) {
            $query->where('transaction_id', $unit);
        }
        if ($batch) {
            $query->where('batch', $batch);
        }
        if ($expiry) {
            $query->where('expiry', $expiry);
        }

        return $query->sum('in_qty') - $query->sum('out_qty') - $query->sum('booked_qty');
    }


       public function category()
    {
        return $this->hasOneThrough(
            Category::class, 
            Product::class, 
            'id',      
            'id',         
            'item_id',    
            'category_id'  
        );
    }

    public function subCategory()
    {
        return $this->hasOneThrough(
            SubCategory::class,
            Product::class,
            'id',
            'id',
            'item_id',
            'sub_category_id'
        );
    }

     public function unitRelation() 
    {
     return $this->belongsTo(Unit::class, 'unit', 'id');    } 
     public function product()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }

      public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

       public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }


    public function scopeIntwodate($query, $from, $to)
{
    if ($from && $to) {
        return $query->whereBetween('in_date', [$from, $to]);
    }
    return $query;
}

   
}
