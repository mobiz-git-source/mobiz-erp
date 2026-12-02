<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaterialExpenseDetail extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'material_expense_details';

    protected $fillable = [
        'header_id',
        'product_id',
        'quantity',
        'rate',
        'amount',
        'expense_gl_id',
        'store_id',
        'user_id',
        'unit_id'
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'rate' => 'decimal:3',
        'amount' => 'decimal:3',
    ];

    public function header()
    {
        return $this->belongsTo(MaterialExpenseMaster::class, 'header_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
     public function unit()
    {
        return $this->belongsTo(Unit::class);
    }


    public function expenseGl()
    {
        return $this->belongsTo(AccountHead::class, 'expense_gl_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}