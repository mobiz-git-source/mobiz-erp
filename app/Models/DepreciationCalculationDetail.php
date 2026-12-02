<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class DepreciationCalculationDetail extends Model
{
    protected $table = 'depreciation_calculation_details';
    protected $fillable = [
        'depreceation_calculation_id',
        'asset_id',
        'net_book_value',
        'depreceation_amount',
        'month',
        'year',
        'in_date',
        'store_id',
        'user_id'
        ];
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
      public function assets(){
       
       return $this->hasMany('App\Models\AssetsMaster','id','asset_id');
    }


}
