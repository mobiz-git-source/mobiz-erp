<?php

namespace App\Services\Reconciliation\Checks;

use App\Services\Reconciliation\ReconciliationCheckInterface;
use Illuminate\Support\Facades\DB;

/**
 * Flags suppliers whose ACTIVE (status = 1) supplier_outstanding rows carry a
 * non-zero "paid" total, i.e. SUM(amount) - SUM(paid) <> SUM(amount).
 */
class SupplierOutstandingPaidCheck implements ReconciliationCheckInterface
{
    public function name(): string
    {
        return 'Supplier Outstanding With Paid Amount';
    }

    public function headers(): array
    {
        return ['Store ID', 'Supplier ID', 'Supplier', 'Balance (Amount - Paid)', 'Total Amount', 'Total Paid'];
    }

    public function run(int $storeId): array
    {
        $tolerance = (float) config('reconciliation.tolerance', 0);

        $rows = DB::table('supplier_outstanding as o')
            ->join('suppliers as s', function ($j) {
                $j->on('o.supplier_id', '=', 's.id')
                  ->on('o.store_id', '=', 's.store_id');
            })
            ->where('o.store_id', $storeId)
            ->where('o.status', 1)
            ->whereNull('o.deleted_at')
            ->groupBy('o.supplier_id', 's.name')
            ->havingRaw('ABS(COALESCE(SUM(o.paid), 0)) > ?', [$tolerance])
            ->orderBy('s.name')
            ->select(
                'o.supplier_id',
                's.name',
                DB::raw('COALESCE(SUM(o.amount),0) - COALESCE(SUM(o.paid),0) as balance'),
                DB::raw('COALESCE(SUM(o.amount),0) as total_amount'),
                DB::raw('COALESCE(SUM(o.paid),0) as total_paid')
            )
            ->get();

        return $rows->map(fn ($r) => [
            'Store ID'                => $storeId,
            'Supplier ID'             => $r->supplier_id,
            'Supplier'                => $r->name,
            'Balance (Amount - Paid)' => number_format($r->balance, 2),
            'Total Amount'            => number_format($r->total_amount, 2),
            'Total Paid'              => number_format($r->total_paid, 2),
        ])->all();
    }
}
