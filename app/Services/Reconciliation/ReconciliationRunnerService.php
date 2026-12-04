<?php

namespace App\Services\Reconciliation;

use Illuminate\Support\Facades\DB;

class ReconciliationRunnerService
{
    /**
     * Run every registered check against every active store.
     *
     * @return array<int, array<string, array{headers: string[], rows: array}>>
     *   Keyed by store_id, then by check name — only entries with actual
     *   discrepancies are included. Empty array = everything reconciles clean.
     */
    public function run(): array
    {
        // Only reconcile stores that (a) are active, and (b) actually have
        // at least one account_transactions entry (no point reconciling a
        // store with no ledger activity at all).
        $storeIds = DB::table('store')
            ->where('store.status', 1)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('account_transactions')
                    ->whereColumn('account_transactions.store_id', 'store.id')
                    ->whereNull('account_transactions.deleted_at');
            })
            ->pluck('store.id');
        $checkClasses = config('reconciliation.checks', []);

        $results = [];
        $found = [];   // [storeId, checkClass] that found something on the first look

        foreach ($storeIds as $storeId) {
            foreach ($checkClasses as $checkClass) {
                /** @var ReconciliationCheckInterface $check */
                $check = app($checkClass);
                $rows = $check->run($storeId);

                if (!empty($rows)) {
                    $found[] = [$storeId, $checkClass];
                    $results[$storeId][$check->name()] = [
                        'headers' => $check->headers(),
                        'rows'    => $rows,
                    ];
                }
            }
        }

        // (2026-12-04) second look: a document saved while a check was reading its two sides (e.g. the customer
        // outstanding before a receipt and the ledger after it) gives a difference that is gone a moment later.
        // Every check that found something runs once more after a short wait; only what it still finds is reported.
        $wait = (int) config('reconciliation.recheck_seconds', 20);
        if ($found && $wait > 0) {
            sleep($wait);
            foreach ($found as [$storeId, $checkClass]) {
                $check = app($checkClass);
                $rows = $check->run($storeId);
                if (empty($rows)) {
                    unset($results[$storeId][$check->name()]);
                    if (empty($results[$storeId])) unset($results[$storeId]);
                } else {
                    $results[$storeId][$check->name()] = ['headers' => $check->headers(), 'rows' => $rows];
                }
            }
        }

        return $results;
    }
}
