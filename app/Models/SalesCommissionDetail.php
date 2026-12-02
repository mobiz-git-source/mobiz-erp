<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SalesCommissionDetail extends Model
{
    protected $table = 'sales_commission_details';
    protected $fillable = [
        'sales_commission_id',
        'user_id',
        'collection_amount',
        'commission',
        // ✅ CONFIRMED FIX (2026-08-02): both were missing from $fillable.
        // SalescommissionController::store() creates rows via
        // SalesCommissionDetail::create([...]) with both of these in the
        // array -- Eloquent silently drops any key not listed here during
        // mass assignment, so commission_type has been saved as NULL on
        // every row all along, and commission_percentage (added
        // 2026-08-02, records the rate actually used for this specific
        // calculation) would have been silently dropped too.
        'commission_type',
        'commission_percentage',
        'year',
        'month',
        'store_id',
        'approve_user'
        ];
    use HasFactory;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function user()
{
    return $this->belongsTo(User::class, 'user_id');
}
  
}
