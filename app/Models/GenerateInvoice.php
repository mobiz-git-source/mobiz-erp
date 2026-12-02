<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class GenerateInvoice extends Model
{
      use HasFactory,SoftDeletes;

    protected $table = 'generate_invoice_joborder';

    protected $fillable = [
         'customer_id','invoice_no','invoice_date','status','store_id','user_id','currency','exchange_rate',
         'amount','vat','total',''
        
    ]; 

        public function customer() {
    return $this->belongsTo(Customer::class, 'customer_id');
}

}
