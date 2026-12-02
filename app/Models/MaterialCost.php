<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaterialCost extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'material_costs';
    protected $fillable = [
        'id', 
        'item_id',
        'purchase_id',
        'store_id',
        'in_date',
        'quantity',
        'total_value',
        'current_wac',
        'entry_type',
        'reference_type',
        'notes',
        'user_id',
        'unit_id'
    ];

    // Constants for entry types
    const ENTRY_SYSTEM = 'system';
    const ENTRY_MANUAL = 'manual';
    
    // Constants for reference types
    const REF_PURCHASE = 'purchase';
    const REF_MANUAL_ADJUSTMENT = 'manual';
   

    /**
     * Get the product associated with the material cost
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }
       public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * Get the purchase associated with the material cost
     */
    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    /**
     * Scope for manual entries
     */
    public function scopeManual($query)
    {
        return $query->where('entry_type', self::ENTRY_MANUAL);
    }

    /**
     * Scope for system entries
     */
    public function scopeSystem($query)
    {
        return $query->where('entry_type', self::ENTRY_SYSTEM);
    }

    /**
     * Check if entry can be edited
     */
    public function canEdit()
    {
        return $this->entry_type === self::ENTRY_MANUAL;
    }

    /**
     * Check if entry can be deleted
     */
    public function canDelete()
    {
        return $this->entry_type === self::ENTRY_MANUAL;
    }

    /**
     * Get reference description
     */
    public function getReferenceDescriptionAttribute()
    {
        if ($this->purchase_id) {
            return 'Purchase #' . $this->purchase_id;
        }
        
        return ucfirst(str_replace('_', ' ', $this->reference_type));
    }

    /**
     * Get entry type badge class
     */
    public function getEntryTypeBadgeClassAttribute()
    {
        return $this->entry_type === self::ENTRY_SYSTEM ? 'bg-info' : 'bg-success';
    }
}