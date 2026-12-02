<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VasDefinition extends Model
{
    protected $table = 'vas_definitions';
    
    protected $fillable = [
        'code',
        'name',
        'location_store_id',
        'vas_activity_id',
        'status',
        'store_id',
        'user_id'
    ];
    
  
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    
    public function locationStore()
    {
        return $this->belongsTo(Warehouse::class, 'location_store_id');
    }
    
    public function activity()
    {
        return $this->belongsTo(VasActivity::class, 'vas_activity_id');
    }
    
    public function consumed()
    {
        return $this->hasMany(VasDefinitionConsumed::class, 'vas_definition_id');
    }
    
    public function produced()
    {
        return $this->hasMany(VasDefinitionProduced::class, 'vas_definition_id');
    }
    
    // Scope for current store
    public function scopeStore($query)
    {
        return $query->where('store_id', auth()->user()->store_id);
    }
}