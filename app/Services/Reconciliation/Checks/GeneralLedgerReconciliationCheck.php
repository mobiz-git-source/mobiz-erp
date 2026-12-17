<?php

namespace App\Services\Reconciliation\Checks;

use App\Services\Reconciliation\ReconciliationCheckInterface;
use Illuminate\Support\Facades\DB;

class GeneralLedgerReconciliationCheck implements ReconciliationCheckInterface
{
    public function name(): string
    {
        return 'General Ledger Imbalance';
    }

    public function headers(): array
    {
        return ['Store ID', 'Date', 'Reference No', 'Total DR', 'Total CR', 'Difference'];
    }

    public function run(int $storeId): array
    {
        $tolerance = (float) config('reconciliation.tolerance', 0.01);

        $rows = DB::table('account_transactions')
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->groupBy('in_date', 'reference_no')
            ->havingRaw('ABS(COALESCE(SUM(dr),0) - COALESCE(SUM(cr),0)) > ?', [$tolerance])
            ->orderByDesc('in_date')
            ->select(
                'in_date',
                'reference_no',
                DB::raw('COALESCE(SUM(dr),0) as total_dr'),
                DB::raw('COALESCE(SUM(cr),0) as total_cr')
            )
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        return $rows->map(function ($r) use ($storeId) {
            return [
                'Store ID'      => $storeId,
                'Date'          => $r->in_date,
                'Reference No'  => $r->reference_no,
                // (2026-12-17) 3 decimals, as the ledger keeps them: a 0.001-0.004 difference showed as 0.00 (GR3235)
                'Total DR'      => number_format($r->total_dr, 3),
                'Total CR'      => number_format($r->total_cr, 3),
                'Difference'    => number_format($r->total_dr - $r->total_cr, 3),
            ];
        })->all();
    }
}
