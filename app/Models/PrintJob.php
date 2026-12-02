<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PrintJob extends Model
{
        protected $table = 'print_jobs';
protected $fillable = [
    'id',
    'production_id',
    'store_id',
    'zpl_data',
    'status',
    'error_remarks',
    'location_code',
    'quantity',
    'printed_quantity', // Add this
    'created_at', // Add this
    'updated_at', // Add this
];
    
    use HasFactory;

    
    public function Production()
    {
        return $this->belongsTo(Production::class, 'production_id', 'id');
    }
}
