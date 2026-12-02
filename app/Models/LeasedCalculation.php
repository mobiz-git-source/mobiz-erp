<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class LeasedCalculation extends Model
{
    use HasFactory;
    protected $table = 'leased_calculations';
    protected $fillable = [
        'month',
        'year',
        'net_total',
        'store_id',
        'user_id',
        'in_date',
        'invoice_no',
        'narration',
        'status',
        'supplier_id'
        ];
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
  public function customer(){
       
       return $this->hasMany('App\Models\Supplier','id','supplier_id');
    }
    public function details()
    {
        return $this->hasMany(PayrollCalculationDetail::class);
    }

    public function supplier()
{
    return $this->belongsTo(\App\Models\Supplier::class, 'supplier_id', 'id');
}
} 
