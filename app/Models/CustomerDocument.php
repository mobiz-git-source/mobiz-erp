<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerDocument extends Model
{
 protected $table = 'customer_douments_entry';
protected $fillable = ['doc_number','bill_type', 'document_type','agent_code','markup_value','destination_id',
'description','currency_id','export_be_no','document_date','release_to','carrier_agent','delivery_basis',
'store_id','port_of_loading','da_number','ex_rate','export_date','customer_id','importer_code','markup_type',
'exit_point','marks','status','exit_date','user_id'];
    use HasFactory,SoftDeletes;

     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
}

public function details()
{
    return $this->hasMany(CustomerDocumentDetail::class);
}
public function customer()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}

public function currency()
{
    return $this->belongsTo(Currancy::class, 'currency_id');
}

public function destination()
{
    return $this->belongsTo(PortMaster::class, 'destination_id');
}


}
