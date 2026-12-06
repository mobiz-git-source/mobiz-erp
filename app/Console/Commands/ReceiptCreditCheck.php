<?php

namespace App\Console\Commands;

use App\Services\CustomerOutstandingPaid;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-06) Open receipt credit rows (advances, excess kept open, app advances) whose stored `paid` disagrees
 * with the shared formula (CustomerOutstandingPaid::invoiceRow, which now counts what the receipt itself applied
 * plus every later use, from the web, the app, credit allocations and refunds).
 *
 * Typical causes fixed going forward on 2026-12-06:
 *  - a web "Excess Amount" receipt whose excess was used: its paid was recomputed from that use alone, so the
 *    part it had applied came back as open credit;
 *  - a web advance used from the app: the advance screen did not count it (or the app's recompute wiped the
 *    draws made on the advance screen).
 *
 * Preview by default; --apply writes the formula's paid. Read the list before applying.
 *   php artisan receipts:credit-check --store=16
 *   php artisan receipts:credit-check --store=16 --apply
 */
class ReceiptCreditCheck extends Command
{
    protected $signature = 'receipts:credit-check {--store= : store id (all stores when left out)} {--customer= : one customer id} {--apply : write the corrected paid}';
    protected $description = 'Open receipt / advance credit rows whose paid disagrees with what was actually used (preview; --apply to fix)';

    public function handle(): int
    {
        $rows = DB::table('invoice_outstanding as io')
            ->leftJoin('customers as c', 'c.id', '=', 'io.customer_id')
            ->where('io.invoice_type', 'Receipt')->where('io.status', 1)->whereNull('io.deleted_at')
            ->whereColumn('io.amount', '!=', 'io.paid')
            ->when($this->option('store'), fn ($q, $v) => $q->where('io.store_id', (int) $v))
            ->when($this->option('customer'), fn ($q, $v) => $q->where('io.customer_id', (int) $v))
            ->orderBy('io.store_id')->orderBy('io.id')
            ->get(['io.id', 'io.store_id', 'io.customer_id', 'c.name as customer', 'io.invoice_no', 'io.invoice_date', 'io.amount', 'io.paid', 'io.reference']);

        $dec = [];
        $out = [];
        foreach ($rows as $r) {
            $d = $dec[$r->store_id] ??= (int) (DB::table('currancy')->where('store_id', $r->store_id)->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
            $should = CustomerOutstandingPaid::invoiceRow($r->id, $d);
            if (abs(round((float) $r->paid, $d) - $should) < 0.5 / (10 ** $d)) continue;
            $out[] = [$r->id, $r->store_id, mb_strimwidth((string) $r->customer, 0, 28, '…'), $r->invoice_no, $r->invoice_date,
                number_format((float) $r->amount, $d), number_format((float) $r->paid, $d), number_format($should, $d),
                number_format(abs((float) $r->amount - $should), $d), $r->reference === 'advance' ? 'advance line' : ''];
            if ($this->option('apply')) {
                DB::table('invoice_outstanding')->where('id', $r->id)->update(['paid' => $should, 'updated_at' => now()]);
            }
        }

        $this->info($rows->count() . ' open receipt credit row(s) checked, ' . count($out) . ' disagree' . ($this->option('apply') ? ' (fixed)' : ' (preview: --apply to fix)') . '.');
        if ($out) $this->table(['io id', 'store', 'customer', 'receipt', 'date', 'amount', 'paid now', 'paid should be', 'open credit then', 'note'], $out);
        return 0;
    }
}
