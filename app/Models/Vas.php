<?php
// app/Models/Vas.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vas extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'vas';
    
    protected $fillable = [
        'invoice_no',
        'store_id',
        'vas_definition_id',
        'location_store_id',
        'vas_activity_id',
        'vas_date',
        'batch_no',
        'remarks',
        'status',
        'user_id'
    ];
    
    protected $casts = [
        'vas_date' => 'date',
        'status' => 'integer'
    ];
    
    // Status constants
    const STATUS_PENDING = 1;
    const STATUS_CONFIRM = 2;
    const STATUS_CANCELLED = 0;
    
  
    public function vasDefinition(): BelongsTo
    {
        return $this->belongsTo(VasDefinition::class);
    }
    
    
    public function locationStore(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'location_store_id');
    }
    
    public function vasActivity(): BelongsTo
    {
        return $this->belongsTo(VasActivity::class);
    }
    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    
    public function consumedProducts(): HasMany
    {
        return $this->hasMany(VasConsumedProduct::class, 'vas_id');
    }
    
    public function producedProducts(): HasMany
    {
        return $this->hasMany(VasProducedProduct::class, 'vas_id');
    }
    
    // Scope for store
    public function scopeStore($query)
    {
        return $query->where('store_id', auth()->user()->store_id);
    }
    
    public function getStatusTextAttribute()
    {
        return match($this->status) {
            self::STATUS_PENDING => 'Pending',
            self::STATUS_CONFIRM => 'Confirmed',
            self::STATUS_CANCELLED => 'Cancelled',
            default => 'Unknown'
        };
    }
    
    public function getStatusBadgeAttribute()
    {
        return match($this->status) {
            self::STATUS_PENDING => '<span class="badge badge-warning">Pending</span>',
            self::STATUS_CONFIRM => '<span class="badge badge-success">Confirmed</span>',
            self::STATUS_CANCELLED => '<span class="badge badge-danger">Cancelled</span>',
            default => '<span class="badge badge-secondary">Unknown</span>'
        };
    }
}