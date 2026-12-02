<?php

// app/Models/CustomerBalance.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerBalance extends Model
{
    use HasFactory;
    protected $table = 'xact_customer_balances';
    protected $fillable = ['customer_id', 'balance', 'client_code'];
}
