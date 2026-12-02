<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class InvoiceTallyIntegrationExel extends Model
{
    protected $table = 'invoice_tally_integration_by_exel';
    protected $fillable = ['id', 'invoice_date','customer','invoice_no','invoice_amount','balance_amount','store_code','sync_data','invoice_type','cr','dr'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
   
   
}
