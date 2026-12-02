<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollHistory extends Model
{
    use HasFactory; 

     protected $table = 'payroll_histories';
    protected $fillable = [
        'payroll_id',
        'type',
        'component_id',
        'amount',
        'narration',
        'amount',
        
        'store_id',
        'user_id',
    ];

    public function allowanceMaster()
{
    return $this->belongsTo(AllowanceMaster::class, 'component_id');
}

}
