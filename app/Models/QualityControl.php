<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;


    class QualityControl extends Model
    {
        use HasFactory, SoftDeletes;

        protected $fillable = [
            'qc_number',
            'supplier_id',
            'product_id',
            'unit_id',
            'country_id',
            'date_time',
            'batch_lot_no',
            'production_date',
            'expiry_date',
            'quantity',
            'status',
            'qc_inspector_id',
            'remarks',
            'store_id',
            'user_id',
            'reference',
            'qc_parameter_type_id'
        ];

    protected $casts = [
        'date_time' => 'datetime',
        'production_date' => 'date',
        'expiry_date' => 'date',
        'quantity' => 'decimal:3',
    ];

    // Relationships
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function unit()
    {
        return $this->belongsTo(ProductDetail::class, 'unit_id');
    }
    public function User()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function qcInspector()
    {
        return $this->belongsTo(User::class, 'qc_inspector_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }



    public function details()
    {
        return $this->hasMany(QualityControlDetail::class, 'quality_control_id');
    }

    public function scopeStore($query) {
        return $query->where('store_id', Auth::user()->store_id);
    }
     public function unitdata()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function parameterType()
    {
        return $this->belongsTo(QcParameterType::class, 'qc_parameter_type_id');
    }
}
