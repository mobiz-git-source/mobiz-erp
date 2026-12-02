<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class DayCloseDocument extends Model
{
    protected $table = 'day_close_documents';
    protected $fillable = ['id', 'day_close_id','document_name','store_id'];
    use HasFactory,SoftDeletes;
   

   
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
