<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;


class Rol extends Model
{
    protected $table = 'user_rol';
    use HasFactory;
 protected $fillable = [
        'name', 'is_admin', 'is_operations_manager', 'is_marketing_manager', 'is_operations_executive',
        'is_accounts', 'is_sales', 'store_id', 'user_id','is_management','is_production_manager'
    ];
    
    public function users()
    {
        return $this->hasMany(User::class, 'rol_id');
    }
      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
