<?php

namespace App\Services\Reconciliation\Checks;

use App\Services\Reconciliation\ReconciliationCheckInterface;
use Illuminate\Support\Facades\DB;

/** (2026-11-20) the same sales invoice number used twice in one company */
class DuplicateSalesInvoiceNumberCheck implements ReconciliationCheckInterface
{
    public function name(): string { return 'Duplicate sales invoice numbers'; }

    public function headers(): array { return ['Store ID', 'Invoice No', 'Times', 'Invoice IDs']; }

    public function run(int $storeId): array
    {
        return DB::table('goods_out')
            ->where('store_id', $storeId)->whereNotNull('invoice_no')->where('invoice_no', '<>', '')
            ->groupBy('invoice_no')->havingRaw('COUNT(*) > 1')
            ->selectRaw('invoice_no, COUNT(*) AS n, GROUP_CONCAT(id ORDER BY id) AS ids')
            ->limit(200)->get()
            ->map(fn ($r) => ['Store ID' => $storeId, 'Invoice No' => $r->invoice_no, 'Times' => $r->n, 'Invoice IDs' => $r->ids])
            ->all();
    }
}
