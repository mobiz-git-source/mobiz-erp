<?php
namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CloseRegisterDenominations extends Model
{
    use HasFactory;

    protected $table = 'close_register_denominations';

    protected $fillable = [
        'denomination_value',
        'denomination_no',
        'total',
        'in_date',
        'store_id',
        'user_id',
        'cash_register_master_id',
        'cash_registers_id',
    ];
}
