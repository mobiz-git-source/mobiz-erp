<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ReceiptIntegrationDetail extends Model
{
    protected $table = 'receipt_integration_detail';
  
    use HasFactory,SoftDeletes;
    
 
   
}
