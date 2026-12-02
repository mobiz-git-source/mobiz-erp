<?php



namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PackageType extends Model
{
    use HasFactory;

    protected $table = 'package_types'; 

    protected $fillable = [
        'name',
        'status',
        'store_id',
        'user_id',
    ];

  
    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }

   
}
