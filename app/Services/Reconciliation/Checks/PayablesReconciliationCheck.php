<?php

namespace App\Services\Reconciliation\Checks;

use App\Services\Reconciliation\ReconciliationCheckInterface;
use Illuminate\Support\Facades\DB;

class PayablesReconciliationCheck implements ReconciliationCheckInterface
{
    public function name(): string
    {
        return 'Payables Reconciliation';
    }

    public function headers(): array
    {
        return ['Store ID', 'GL Account(s)', 'Outstanding Total', 'GL Balance', 'Difference'];
    }

    public function run(int $storeId): array
    {
        $tolerance = (float) config('reconciliation.tolerance', 0.01);

        $outstandingTotal = (float) DB::table('supplier_outstanding')
            ->where('store_id', $storeId)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->sum('amount');

        // NOTE: same assumption as the receivables check — suppliers assumed
        // store-scoped. Adjust the ->where('store_id', $storeId) line if not.
        $glIds = DB::table('suppliers')
            ->where('store_id', $storeId)
            ->whereNotNull('payable_gl_id')
            ->distinct()
            ->pluck('payable_gl_id')
            ->all();

        if (empty($glIds)) {
            return [];
        }

        $glBalance = (float) DB::table('account_transactions')
            ->where('store_id', $storeId)
            ->whereIn('account_id', $glIds)
            ->whereNull('deleted_at')
            ->selectRaw('COALESCE(SUM(dr),0) - COALESCE(SUM(cr),0) as balance')
            ->value('balance');

        $diff = round($outstandingTotal - $glBalance, 2);

        if (abs($diff) <= $tolerance) {
            return [];
        }

        return [[
            'Store ID'          => $storeId,
            'GL Account(s)'     => implode(', ', $glIds),
            'Outstanding Total' => number_format($outstandingTotal, 2),
            'GL Balance'        => number_format($glBalance, 2),
            'Difference'        => number_format($diff, 2),
        ]];
    }
}
