<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class JobOrderDetail extends Model
{
      use HasFactory,SoftDeletes;

    protected $table = 'job_order_details';

    protected $fillable = [
     'job_order_id','asn_number','charge_code','basis',
        'qty','selling_rate','selling_amount','cost_rate',
        'cost_amount','po_number','store_id','user_id','invoice_no'        
    ]; 

     public function jobOrder()
    {
        return $this->belongsTo(JobOrder::class);
    }

        public function charge() {
    return $this->belongsTo(ChargeMaster::class, 'charge_code');
}

}
