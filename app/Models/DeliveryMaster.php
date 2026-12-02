<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryMaster extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'delivery_masters';

    protected $fillable = [
        'delivery_reference',
        'vehicle_no',
        'container_id',
        'driver',
        'mobile_no',
        'id_number',
        'status',
        'store_id',
        'user_id',
        'loading_type',
        'container_number' 
    ];

    public function scopeStore($query)
    {
        return $query->where('store_id', auth()->user()->store_id);
    }

    public function details()
    {
        return $this->hasMany(DeliveryDetail::class, 'delivery_master_id');
    }

    public function container()
    {
        return $this->belongsTo(ContainerMaster::class, 'container_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
     public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }



 
}
