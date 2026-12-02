<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class SalesCommission extends Model
{
    use HasFactory;
    protected $table = 'sales_commission';
    protected $fillable = [
        'month',
        'year',
        // ✅ CONFIRMED FIX (2026-08-01): these were missing from $fillable.
        // SalescommissionController::store() creates records via
        // SalesCommission::create([...]) with period_start/period_end in
        // the array -- Eloquent silently drops any key not listed here
        // during mass assignment, so those two columns were being saved as
        // NULL on every commission calculation since the period-lock
        // feature was added, regardless of what the controller computed.
        'period_start',
        'period_end',
        'net_total',
        'store_id',
        'user_id',
        'invoice_no',
        'in_date',
        'in_time',
        'narration',
        'status'
        ];
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('sales_commission.store_id',Auth::user()->store_id);
    }

    public function details()
    {
        return $this->hasMany(SalesCommissionDetail::class);
    }

    /**
     * ✅ CONFIRMED FIX (2026-08-01): single source of truth for the
     * commission-period lock, replacing the identical private method that
     * was duplicated across CustomerGroupController and
     * PaymentCollectionReportController (two controllers with no shared
     * base class). Sales commission is calculated from collection totals
     * over a fixed period (SalescommissionController::getSalaryPeriod(),
     * based on each store's configured salary_date) -- once that
     * calculation has run for a period, any new collection, cancellation,
     * or reversal dated inside it would no longer match the commission
     * already calculated, so those actions get blocked.
     *
     * A 'Rejected' commission is treated as unlocking the period again
     * (the calculation was discarded, so the period should be reopened for
     * a corrected run); 'Waiting for Approval' and 'Approved' both lock.
     */
    public static function isDateLocked($storeId, $date)
    {
        return static::where('store_id', $storeId)
            ->where('status', '!=', 'Rejected')
            ->whereDate('period_start', '<=', $date)
            ->whereDate('period_end', '>=', $date)
            ->exists();
    }

    /**
     * ✅ CONFIRMED FIX (2026-08-01): companion to isDateLocked() -- returns
     * every locked period for a store as a plain array of
     * ['start' => ..., 'end' => ...] pairs, for passing to a Blade view so
     * it can validate client-side with no extra request (see
     * group-cheque-collection/new.blade.php). Was previously
     * CustomerGroupController::getLockedCommissionPeriods().
     */
    public static function getLockedPeriods($storeId)
    {
        return static::where('store_id', $storeId)
            ->where('status', '!=', 'Rejected')
            ->whereNotNull('period_start')
            ->whereNotNull('period_end')
            ->get(['period_start', 'period_end'])
            ->map(function ($row) {
                return [
                    'start' => \Carbon\Carbon::parse($row->period_start)->toDateString(),
                    'end' => \Carbon\Carbon::parse($row->period_end)->toDateString(),
                ];
            })
            ->values();
    }
}
