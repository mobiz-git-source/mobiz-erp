<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApiInvoiceNumber extends Model
{
    protected $table = 'invoice_numbers';
    protected $fillable = ['id', 'bill_type','bill_mode','bill_no','bill_prefix','store_id','financial_year'];
    use HasFactory;
    /**
     * DEPRECATED: kept as a safe no-op so existing call sites (~20 across
     * the codebase) don't break or double-increment the counter.
     *
     * The old flow was: ReturnInvoice() reads+returns a number WITHOUT
     * saving it, then (after other work happens) updateinvoiceNumber()
     * re-reads the counter fresh and increments/saves it. That gap between
     * the two calls is exactly what let two concurrent requests read the
     * same un-claimed bill_no and get the same invoice number.
     *
     * ReturnInvoice() now claims (locks + increments + saves) the number
     * in one atomic step, so calling this afterwards is unnecessary and,
     * if left active, would silently burn an extra number on every save.
     */
    public static function updateinvoiceNumber($bill_mode, $store_id)
    {
        // Intentionally left as a no-op. Do not re-enable the increment
        // here — see ReturnInvoice() for where the counter is now claimed.
    }

    /**
     * Atomically claims and returns the next invoice number for a given
     * bill_mode/store. Locks the counter row, increments it, saves it,
     * and returns the formatted string — all inside one transaction, so
     * no other request can read the same un-claimed number.
     *
     * IMPORTANT: call this BEFORE opening any outer DB::beginTransaction()/
     * DB::transaction() in the caller. If this is called from inside an
     * already-open transaction, Laravel downgrades the transaction below
     * to a SAVEPOINT, and releasing a savepoint does NOT release the row
     * lock from lockForUpdate() -- the lock stays held until the OUTER
     * transaction commits, serializing every request for this bill_mode/
     * store_id behind whichever one got there first. This caused a
     * production freeze investigated 2026-09-15 (see GoodsOutReturnApi::
     * create_van_sales_return for the original instance and fix).
     *
     * Logging added 2026-09-15 to catch this pattern anywhere else it
     * exists across the ~25 call sites of this method: waited_seconds
     * isolates time spent blocked on lockForUpdate() itself (proof of
     * contention from another held transaction), total_seconds catches
     * any other slowness in the claim. Grep laravel.log for
     * "InvoiceNumber" during a reported freeze to see exactly which
     * bill_mode/store_id is contended and for how long.
     */
    public static function ReturnInvoice($bill_mode, $store_id)
    {
        // (2026-11-18) phase 2: the ERP's numbering (App\Models\InvoiceNumber::nextInvoiceNumber) -- same lock and
        // claim as before, plus the store's number format ("with year") and a clear error when the counter row is
        // missing. ERP screens that peeked at the next number and saved it later now claim it the same way, so the
        // app and the ERP can no longer hand out the same number.
        return \App\Models\InvoiceNumber::nextInvoiceNumber($bill_mode, $store_id);
    }

    /**
     * Same atomic claim pattern as ReturnInvoice(), but returns the raw
     * incremented integer instead of a prefixed/padded string. Use this for
     * counters that feed a plain integer column (e.g. group_no on
     * stock_transactions) rather than a formatted invoice/bill number.
     *
     * Added 2026-09-16 to replace `DB::table(...)->lockForUpdate()->max('group_no')`
     * patterns, which lock based on a full scan when group_no isn't the
     * leading column of an index (confirmed the case for both
     * stock_transactions and warehouse_stock_transactions) -- every call
     * anywhere in the system was serializing behind that scan. This claims
     * a dedicated counter row instead: O(1) lock, same safety guarantee.
     *
     * Requires a seed row in invoice_numbers for the given bill_mode/store_id
     * combination before first use -- see the migration note where this is
     * called. Call this BEFORE opening any outer DB::beginTransaction()/
     * DB::transaction() in the caller, for the same reason documented on
     * ReturnInvoice() above.
     */
    public static function ReturnNextNumber($bill_mode, $store_id)
    {
        $start = microtime(true);

        $result = \DB::transaction(function () use ($bill_mode, $store_id) {
            $waitedForLock = microtime(true);

            $counter = self::where('bill_mode', $bill_mode)
                ->where('store_id', $store_id)
                ->lockForUpdate()
                ->first();

            $lockAcquiredAfter = microtime(true) - $waitedForLock;
            if ($lockAcquiredAfter > 0.5) {
                \Log::warning('InvoiceNumber lock wait exceeded 500ms', [
                    'bill_mode' => $bill_mode,
                    'store_id' => $store_id,
                    'waited_seconds' => round($lockAcquiredAfter, 3),
                ]);
            }

            if (!$counter) {
                throw new \Exception("InvoiceNumber::ReturnNextNumber: no counter row found for bill_mode={$bill_mode}, store_id={$store_id}. Seed it first.");
            }

            $counter->bill_no = $counter->bill_no + 1;
            $counter->save();

            return $counter->bill_no;
        });

        $totalSeconds = microtime(true) - $start;
        if ($totalSeconds > 0.5) {
            \Log::warning('InvoiceNumber::ReturnNextNumber took too long', [
                'bill_mode' => $bill_mode,
                'store_id' => $store_id,
                'total_seconds' => round($totalSeconds, 3),
            ]);
        }

        return $result;
    }
}
