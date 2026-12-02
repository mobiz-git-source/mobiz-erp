<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncrementDetail extends Model
{
    use HasFactory;
       protected $table = 'increment_details';
    protected $fillable = [
        'increment_id',
        'type',
        'component_id',
        'old_amount',
        'new_amount',
        'store_id',
        'user_id',
    ];
   public function allowance()
    {
        return $this->belongsTo(AllowanceMaster::class, 'component_id');
    }
}
