<?php

namespace App\Services\Reconciliation\Checks;

use App\Services\Reconciliation\ReconciliationCheckInterface;
use Illuminate\Support\Facades\DB;

/** (2026-11-20) one invoice / return with more than one active outstanding row (counted twice in the customer's balance) */
class DuplicateOutstandingRowCheck implements ReconciliationCheckInterface
{
    public function name(): string { return 'Invoice counted twice in customer balances'; }

    public function headers(): array { return ['Store ID', 'Type', 'Document', 'Active rows', 'Total', 'Outstanding IDs']; }

    public function run(int $storeId): array
    {
        return DB::table('invoice_outstanding')
            ->where('store_id', $storeId)->where('status', 1)->whereNull('deleted_at')->whereNotNull('master_id')
            ->whereIn('invoice_type', ['sales', 'sales_return', 'salesreturn'])
            ->groupBy('invoice_type', 'master_id')->havingRaw('COUNT(*) > 1')
            ->selectRaw('invoice_type, master_id, MIN(invoice_no) AS doc, COUNT(*) AS n, SUM(amount) AS total, GROUP_CONCAT(id ORDER BY id) AS ids')
            ->limit(200)->get()
            ->map(fn ($r) => ['Store ID' => $storeId, 'Type' => $r->invoice_type, 'Document' => $r->doc, 'Active rows' => $r->n,
                'Total' => number_format((float) $r->total, 2), 'Outstanding IDs' => $r->ids])
            ->all();
    }
}
