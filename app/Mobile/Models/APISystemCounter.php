<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * This app's (api) copy of the shared counter model -- e.g.
 * stock_transaction_group / warehouse_stock_transaction_group.
 *
 * Migrated 2026-09-30 off invoice_numbers (where these lived as two
 * store_id=0/bill_type='system' rows) specifically so a counter like this
 * can never be affected by config work done against invoice_numbers (bulk
 * bill_prefix corrections, a new UNIQUE constraint, an admin screen for
 * bill_type/bill_prefix, etc.) -- this table has exactly one purpose and
 * nothing else should read or write it.
 *
 * Backed by the system_counters table -- ONE physical table, shared by
 * both this app and the erp web app (both point at the same database).
 * erp has its own copy of this same class, named plain SystemCounter (not
 * APISystemCounter) -- the two class names are kept distinct across the
 * two codebases so it's always clear from a stack trace or an import line
 * which app's code is running, even though both point at the one shared
 * table. Keep both classes' behavior identical if either is changed.
 *
 * stock_transactions/warehouse_stock_transactions are written by both this
 * app AND the erp web app, but erp still generates its own group_no via
 * Model::max('group_no')+1 in ~20+ controllers (not yet migrated onto this
 * mechanism). The two are not unified yet -- erp's max() naturally stays
 * ahead of whatever this counter has produced as long as this app's
 * claim-then-insert happens promptly, but that's an accepted interim
 * tradeoff, not a full fix, until every erp call site is converted.
 *
 * Same atomic-claim pattern already proven safe in
 * InvoiceNumber::ReturnInvoice()/ReturnNextNumber() (see that model): lock
 * the row, increment, save, all inside one transaction.
 *
 * IMPORTANT: call this BEFORE opening any outer DB::beginTransaction()/
 * DB::transaction() in the caller. If called from inside an already-open
 * transaction, Laravel downgrades the transaction below to a SAVEPOINT,
 * and releasing a savepoint does NOT release the row lock from
 * lockForUpdate() -- the lock stays held until the OUTER transaction
 * commits, serializing every caller behind whichever request got there
 * first. This exact mistake caused a production freeze investigated
 * 2026-09-15 (GoodsOutReturnApi::create_van_sales_return) and is the whole
 * reason InvoiceNumber::ReturnNextNumber() was introduced on 2026-09-16 --
 * do not reintroduce it here.
 */
class APISystemCounter extends Model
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
                \Log::warning('APISystemCounter lock wait exceeded 500ms', [
                    'counter_key' => $key,
                    'waited_seconds' => round($lockAcquiredAfter, 3),
                ]);
            }

            if (!$counter) {
                throw new \Exception("APISystemCounter::next: no counter row found for counter_key='{$key}'. Seed it first.");
            }

            // never hand out a number that is already in the table (see GUARDED)
            $value = (int) $counter->value;
            if (isset(self::GUARDED[$key])) {
                $max = (int) DB::table(self::GUARDED[$key])->max('group_no');
                if ($max > $value) {
                    \Log::warning('APISystemCounter behind its table -- moved forward', ['counter_key' => $key, 'counter' => $value, 'table_max' => $max]);
                    $value = $max;
                }
            }

            $counter->value = $value + 1;
            $counter->save();

            return $counter->value;
        });

        $totalSeconds = microtime(true) - $start;
        if ($totalSeconds > 0.5) {
            \Log::warning('APISystemCounter::next took too long', [
                'counter_key' => $key,
                'total_seconds' => round($totalSeconds, 3),
            ]);
        }

        return $result;
    }
}
