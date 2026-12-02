<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductionIntegration extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'production_integration';
  
    
    protected $fillable = [
        'store_code', 'in_date', 'in_time', 'production_no', 'warehouse','sync_data',
    ];

    public function productionDetails()
    {
        return $this->hasMany(ProductionDetailIntegration::class, 'production_id');
    }

    public function scopeSynchData($query)
    {
         return $query->where('sync_data',1);
    }
     public function scopeStore($query,$store)
    {
         return $query->where('store_code',$store);
    }
        public function scopeDate($query,$date)
    {
         return $query->where('in_date',$date);
    }
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
    public function inventory_stock_out(){
     return $this->hasMany('App\Models\ProductionDetailIntegration', 'production_id')
     ->join('products','products.id','=','production_detail_integration.item')
     ->where(function ($query) {
         $query->where('type', 'ByProduct')
               ->orWhere('type', 'Product');
     })
     ->select('production_detail_integration.*','products.name as item');
         
     }
     public function inventory_stock_in(){
          return $this->hasMany('App\Models\ProductionDetailIntegration', 'production_id')
          ->join('products','products.id','=','production_detail_integration.item')
          ->where('type', 'Component')
          ->select('production_detail_integration.*','products.name as item');
           
       }
}
