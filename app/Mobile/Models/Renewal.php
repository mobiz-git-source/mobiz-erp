<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class Renewal extends Model
{
    protected $table = 'renewal';
    protected $fillable = ['id', 'store_id','suscription_end_date','description'];
    use HasFactory;
    public static function create_renewel($request)
    {
        self::create($request->all());
    }
}
