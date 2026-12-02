<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class JobOrder extends Model
{
        use HasFactory,SoftDeletes;

    protected $table = 'job_orders';

    protected $fillable = [
         'customer_id','job_number','date','status','store_id','user_id'
        
    ]; 

     public function details()
    {
        return $this->hasMany(JobOrderDetail::class);
    }

    public function customer() {
    return $this->belongsTo(Customer::class, 'customer_id');
}

public function user() {
    return $this->belongsTo(User::class, 'user_id');
}

}
