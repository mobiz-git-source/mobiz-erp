<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ChequeCollectionDetail extends Model
{
    protected $table = 'cheque_collection_detail';
    
       protected $fillable = [
    'cheque_collection_master_id',
    'cheque_receipt_id',
    'invoice_id',
    'customer_id',
    'invoive_no',
    'customer_type',
    'amount',
    'status',
    'store_id',
    'user_id',
];

    use HasFactory,SoftDeletes;
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function customer()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}
public function group()
{
    return $this->belongsTo(CustomerGroup::class, 'customer_id');
}

public function chequeCollectionMaster() {
    return $this->belongsTo(ChequeCollectionMaster::class, 'cheque_collection_master_id', 'id');
}
 public function scopeIntwodate($query,$from_date,$to_date)
 {
      return $query->where(function($query)use ($from_date,$to_date) {
                         if ($from_date && $to_date) {
                             $query->whereBetween('created_at', [$from_date, $to_date]);
                         }
                          });
 } 
 public function goodsOut()
{
    return $this->belongsTo(GoodsOut::class, 'invoive_no', 'invoice_no');
}
public function groupCollection()
{
    return $this->belongsTo(
        GroupChequeCollection::class,
        'cheque_receipt_id',
        'id'
    );
}

public function InvoiceOutstanding()
{
    return $this->belongsTo(I::class, 'customer_id');
}
}
