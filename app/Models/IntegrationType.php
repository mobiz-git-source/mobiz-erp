<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class IntegrationType extends Model
{
    protected $table = 'integrationtype';
     protected $fillable = ['id', 'code','integration_value','is_default','integration_type','store_id',''];

   
    use HasFactory;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
