<?php

namespace App\Services\Reconciliation\Checks;

use App\Services\Reconciliation\ReconciliationCheckInterface;
use Illuminate\Support\Facades\DB;

/**
 * Flags customers whose ACTIVE (status = 1) invoice_outstanding rows carry a
 * non-zero "paid" total, i.e. SUM(amount) - SUM(paid) <> SUM(amount).
 */
class CustomerOutstandingPaidCheck implements ReconciliationCheckInterface
{
    public function name(): string
    {
        return 'Customer Outstanding With Paid Amount';
    }

    public function headers(): array
    {
        return ['Store ID', 'Customer ID', 'Customer', 'Balance (Amount - Paid)', 'Total Amount', 'Total Paid'];
    }

    public function run(int $storeId): array
    {
        $tolerance = (float) config('reconciliation.tolerance', 0);

        $rows = DB::table('invoice_outstanding as o')
            ->join('customers as c', function ($j) {
                $j->on('o.customer_id', '=', 'c.id')
                  ->on('o.store_id', '=', 'c.store_id');
            })
            ->where('o.store_id', $storeId)
            ->where('o.status', 1)
            ->whereNull('o.deleted_at')
            ->groupBy('o.customer_id', 'c.name')
            ->havingRaw('ABS(COALESCE(SUM(o.paid), 0)) > ?', [$tolerance])
            ->orderBy('c.name')
            ->select(
                'o.customer_id',
                'c.name',
                DB::raw('COALESCE(SUM(o.amount),0) - COALESCE(SUM(o.paid),0) as balance'),
                DB::raw('COALESCE(SUM(o.amount),0) as total_amount'),
                DB::raw('COALESCE(SUM(o.paid),0) as total_paid')
            )
            ->get();

        return $rows->map(fn ($r) => [
            'Store ID'                => $storeId,
            'Customer ID'             => $r->customer_id,
            'Customer'                => $r->name,
            'Balance (Amount - Paid)' => number_format($r->balance, 2),
            'Total Amount'            => number_format($r->total_amount, 2),
            'Total Paid'              => number_format($r->total_paid, 2),
        ])->all();
    }
}
