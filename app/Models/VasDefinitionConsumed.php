<?php
// app/Models/VasDefinitionConsumed.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VasDefinitionConsumed extends Model
{
    protected $table = 'vas_definitions_consumed';
    
    protected $fillable = [
        'vas_definition_id',
        'product_id',
        'unit_id',
        'quantity',
        'base_quantity',
        'store_id',
        'user_id'
    ];
    
    public function vasDefinition()
    {
        return $this->belongsTo(VasDefinition::class, 'vas_definition_id');
    }
    
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
    
    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }
    
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}