<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;


class MaterialExpenseMaster extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'material_expense_master';
    protected $fillable = [
        'store_id',
        'user_id',
        'date',
        'narration',
        'status',
        'total_amount',
        'invoice_no',
        'warehouse_id',
        'reversal_invoice_no'

    ];

    protected $casts = [
        'date' => 'date',
        'total_amount' => 'decimal:3',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
     public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function details()
    {
        return $this->hasMany(MaterialExpenseDetail::class, 'header_id');
    }
      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}