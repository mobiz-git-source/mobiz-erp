<?php

namespace App\Services\Reconciliation\Checks;

use App\Services\Reconciliation\ReconciliationCheckInterface;
use Illuminate\Support\Facades\DB;

/**
 * (2026-11-20) a sales invoice whose outstanding amount differs from the invoice total. Only invoices from the date the
 * company's ledger starts (its first account entry): older ones were brought in as opening balances. Cancelled
 * invoices (status 0) are left out.
 */
class InvoiceOutstandingMismatchCheck implements ReconciliationCheckInterface
{
    public function name(): string { return 'Invoice total vs customer outstanding'; }

    public function headers(): array { return ['Store ID', 'Invoice No', 'Date', 'Invoice Total', 'Outstanding', 'Difference']; }

    public function run(int $storeId): array
    {
        // (2026-11-20) from the date the company started accounting in the ERP (config reconciliation.accounting_start, e.g.
        // company 16 = 2025-05-15: older invoices were van-only and went into the opening balances), else its first ledger line
        $start = config('reconciliation.accounting_start.' . $storeId)
            ?: DB::table('account_transactions')->where('store_id', $storeId)->whereNull('deleted_at')->min('in_date');
        if (!$start) return [];
        return DB::table('goods_out as g')
            ->join('invoice_outstanding as io', function ($j) {
                $j->on('io.master_id', '=', 'g.id')->on('io.store_id', '=', 'g.store_id')
                  ->where('io.invoice_type', 'sales')->where('io.status', 1)->whereNull('io.deleted_at');
            })
            ->where('g.store_id', $storeId)->where('g.status', '<>', 0)->where('g.in_date', '>=', $start)
            ->whereRaw('ABS(io.amount - g.grand_total) >= 0.01')
            // (2026-11-20) a cash sale posted straight to cash (nothing to the customer's account) has nothing open: an
            // outstanding of 0 is right for it, not a mismatch
            ->whereRaw("NOT (io.amount = 0 AND COALESCE(io.paid,0) = 0 AND NOT EXISTS (SELECT 1 FROM account_transactions t
                JOIN customers c ON c.receivable_gl_id = t.account_id AND c.id = g.customer_id
                WHERE t.store_id = g.store_id AND t.reference_no = g.invoice_no AND t.deleted_at IS NULL AND COALESCE(t.dr,0) - COALESCE(t.cr,0) <> 0))")
            ->orderByDesc('g.in_date')->limit(200)
            ->get(['g.invoice_no', 'g.in_date', 'g.grand_total', 'io.amount'])
            ->map(fn ($r) => ['Store ID' => $storeId, 'Invoice No' => $r->invoice_no, 'Date' => $r->in_date,
                'Invoice Total' => number_format((float) $r->grand_total, 3), 'Outstanding' => number_format((float) $r->amount, 3),
                'Difference' => number_format((float) $r->amount - (float) $r->grand_total, 3)])
            ->all();
    }
}
