<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class StockTransaction extends Model
{
    protected $table = 'stock_transactions';
    protected $fillable = ['id','group_no', 'in_date','in_time','item_id','in_qty','out_qty','converted_in_qty','converted_out_qty','invoice_number','transaction_id','transaction_type','description','user_id','van_id'];
    use HasFactory,SoftDeletes;

    // The qty columns were changed from DOUBLE to DECIMAL(14,3) (exact sums).
    // PHP reads DECIMAL as a string ("25.300"); these casts keep Eloquent results
    // and their JSON (e.g. the van app API) as numbers, exactly as with DOUBLE.
    protected $casts = [
        'in_qty'            => 'float',
        'out_qty'           => 'float',
        'converted_in_qty'  => 'float',
        'converted_out_qty' => 'float',
    ];

     public function scopeStore($query)
     {
          return $query->where('stock_transactions.store_id',Auth::user()->store_id);
     }
     public function scopeVanData($query,$value)
     {    return $query->where(function($query)use ($value) {
        if ($value>0) {
            $query->where('stock_transactions.van_id', $value);
        }
         });
     }
          public function scopeUserData($query,$value)
     {    return $query->where(function($query)use ($value) {
        if ($value>0) {
            $query->where('stock_transactions.user_id', $value);
        }
         });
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
      public function user(){
        return $this->hasMany(User::class,'id','user_id')->select(['id','name']);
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
