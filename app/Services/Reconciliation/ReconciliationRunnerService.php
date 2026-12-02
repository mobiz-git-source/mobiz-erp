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

        foreach ($storeIds as $storeId) {
            foreach ($checkClasses as $checkClass) {
                /** @var ReconciliationCheckInterface $check */
                $check = app($checkClass);
                $rows = $check->run($storeId);

                if (!empty($rows)) {
                    $results[$storeId][$check->name()] = [
                        'headers' => $check->headers(),
                        'rows'    => $rows,
                    ];
                }
            }
        }

        return $results;
    }
}
