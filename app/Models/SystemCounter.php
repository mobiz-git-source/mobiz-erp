<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * erp's own copy of the shared counter model -- same table
 * (system_counters), different class name than the api app's copy on
 * purpose: this class is SystemCounter here in erp; the api app's
 * equivalent is named APISystemCounter. Both point at the ONE physical
 * system_counters table (both apps share one database) -- the two class
 * names are kept distinct across the two codebases so it's always clear
 * from a stack trace or an import line which app's code is running, same
 * pattern already used for InvoiceNumber.php, which also exists separately
 * in both codebases against one shared invoice_numbers table. Keep both
 * classes' behavior identical if either is changed.
 *
 * NO migration needed for this app -- the table already exists (created
 * by the api app's migration). Deploying this file alone is enough to let
 * erp controllers start calling SystemCounter::next(...) too.
 *
 * Currently unused by erp: none of erp's ~20+ group_no call sites
 * (StockTransaction/WarehouseStockTransaction) have been converted yet --
 * erp still generates its own group_no via Model::max('group_no')+1. This
 * file is dropped in ahead of that migration so each controller can be
 * converted one at a time without needing a separate deploy per file.
 * Until a given controller is converted, it is NOT protected by this
 * counter and still relies on erp's live max() naturally staying ahead of
 * whatever the api app claims (see APISystemCounter.php in the api app for
 * the full note on that interim tradeoff).
 *
 * Same atomic-claim pattern already proven safe in
 * InvoiceNumber::ReturnInvoice()/ReturnNextNumber() (see that model in
 * this app): lock the row, increment, save, all inside one transaction.
 *
 * IMPORTANT: call this BEFORE opening any outer DB::beginTransaction()/
 * DB::transaction() in the caller. If called from inside an already-open
 * transaction, Laravel downgrades the transaction below to a SAVEPOINT,
 * and releasing a savepoint does NOT release the row lock from
 * lockForUpdate() -- the lock stays held until the OUTER transaction
 * commits, serializing every caller behind whichever request got there
 * first. This exact mistake caused a production freeze investigated
 * 2026-09-15 in the api app (GoodsOutReturnApi::create_van_sales_return)
 * and is the whole reason InvoiceNumber::ReturnNextNumber() was
 * introduced there on 2026-09-16 -- do not reintroduce it here. Several
 * of erp's own group_no call sites currently run INSIDE an outer
 * transaction, so converting each one will require moving the counter
 * claim out ahead of that transaction, not just swapping the line in place.
 */
class SystemCounter extends Model
{
    protected $table = 'system_counters';
    protected $fillable = ['counter_key', 'value'];

    /**
     * (2026-10-27) Counters that must stay ahead of MAX(group_no) of their
     * table. Both apps still have code that takes MAX(group_no)+1 (erp: ~20+
     * stock call sites; until 2026-10-27 also production GL posting), which
     * runs ahead of the counter; the counter then handed out numbers that
     * were already used. Each table needs an index on group_no -- this reads
     * MAX(group_no) on every claim. Keep identical in SystemCounter (erp) and
     * APISystemCounter (api).
     */
    private const GUARDED = [
        'account_transactions_group'        => 'account_transactions',
        'warehouse_stock_transaction_group' => 'warehouse_stock_transactions',
        'stock_transaction_group'           => 'stock_transactions',
    ];

    public static function next($key)
    {
        $start = microtime(true);

        $result = DB::transaction(function () use ($key) {
            $waitedForLock = microtime(true);

            $counter = self::where('counter_key', $key)
                ->lockForUpdate()
                ->first();

            $lockAcquiredAfter = microtime(true) - $waitedForLock;
            if ($lockAcquiredAfter > 0.5) {
                \Log::warning('SystemCounter lock wait exceeded 500ms', [
                    'counter_key' => $key,
                    'waited_seconds' => round($lockAcquiredAfter, 3),
                ]);
            }

            if (!$counter) {
                throw new \Exception("SystemCounter::next: no counter row found for counter_key='{$key}'. Seed it first.");
            }

            // never hand out a number that is already in the table (see GUARDED)
            $value = (int) $counter->value;
            if (isset(self::GUARDED[$key])) {
                $max = (int) DB::table(self::GUARDED[$key])->max('group_no');
                if ($max > $value) {
                    \Log::warning('SystemCounter behind its table -- moved forward', ['counter_key' => $key, 'counter' => $value, 'table_max' => $max]);
                    $value = $max;
                }
            }

            $counter->value = $value + 1;
            $counter->save();

            return $counter->value;
        });

        $totalSeconds = microtime(true) - $start;
        if ($totalSeconds > 0.5) {
            \Log::warning('SystemCounter::next took too long', [
                'counter_key' => $key,
                'total_seconds' => round($totalSeconds, 3),
            ]);
        }

        return $result;
    }
}
