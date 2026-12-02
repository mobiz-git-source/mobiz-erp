<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Read-only audit: finds every invoice_outstanding row that is cancelled
 * (status = 0) while a CONFIRMED payment allocation still exists against it
 * -- the exact class of bug found in production for SI15136 (invoice_
 * outstanding.id = 81174, cancelled while cheque_collection_detail
 * .cheque_receipt_id = 3328 / GR2543 was still allocated against it).
 *
 * Does NOT write anything. This is purely to establish the full scope
 * before deciding on a correction strategy, since fixing each case requires
 * a business decision (reverse the cancellation? free the payment up as
 * unallocated credit? reapply it elsewhere?) that depends on what actually
 * happened in each individual case -- not something safe to guess and
 * auto-correct.
 *
 * Run:
 *   php artisan invoice:audit-cancelled-with-allocation
 */
class AuditCancelledInvoicesWithAllocation extends Command
{
    protected $signature = 'invoice:audit-cancelled-with-allocation';
    protected $description = 'Find every cancelled invoice that still has a confirmed payment allocation against it';

    public function handle()
    {
        $this->info('--- Web (cheque/cash) allocations against cancelled invoices ---');
        $webCases = DB::table('invoice_outstanding as io')
            ->join('cheque_collection_detail as ccd', 'ccd.invoice_id', '=', 'io.id')
            ->join('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
            ->where('io.status', 0)
            ->where('ccm.status', 2)
            ->whereNull('ccd.deleted_at')
            ->select(
                'io.id as invoice_outstanding_id',
                'io.invoice_no',
                'io.customer_id',
                'io.store_id',
                'io.amount as invoice_amount',
                'io.paid as invoice_paid',
                'ccd.id as detail_id',
                'ccd.amount as allocated_amount',
                'ccm.invoice_no as receipt_no',
                'ccm.id as cheque_collection_master_id',
                'ccd.cheque_collection_master_id as cheque_receipt_id'
            )
            ->get();

        $this->renderTable($webCases, ['invoice_outstanding_id', 'invoice_no', 'customer_id', 'store_id', 'invoice_amount', 'invoice_paid', 'allocated_amount', 'receipt_no', 'cheque_receipt_id']);

        $this->newLine();
        $this->info('--- App/van + advance-allocation payments against cancelled invoices ---');

        $advanceCases = DB::table('invoice_outstanding as io')
            ->join('sales_payment_collection as spc', 'spc.invoice_outstanding_id', '=', 'io.id')
            ->where('io.status', 0)
            ->where('spc.collection_type', 'Advance Allocation')
            ->whereNull('spc.deleted_at')
            ->select(
                'io.id as invoice_outstanding_id',
                'io.invoice_no',
                'io.customer_id',
                'io.store_id',
                'io.amount as invoice_amount',
                'io.paid as invoice_paid',
                'spc.id as detail_id',
                'spc.amount as allocated_amount',
                'spc.master_id as advance_group_cheque_collection_id',
                DB::raw("'Advance Allocation' as source")
            )
            ->get();

        $appCases = DB::table('invoice_outstanding as io')
            ->join('sales_payment_collection as spc', 'spc.invoice_outstanding_id', '=', 'io.id')
            ->join('payment_collection_master as pcm', 'pcm.id', '=', 'spc.master_id')
            ->where('io.status', 0)
            ->where(function ($q) {
                $q->whereNull('spc.collection_type')
                  ->orWhere('spc.collection_type', '!=', 'Advance Allocation');
            })
            ->where('pcm.status', 2)
            ->whereNull('spc.deleted_at')
            ->select(
                'io.id as invoice_outstanding_id',
                'io.invoice_no',
                'io.customer_id',
                'io.store_id',
                'io.amount as invoice_amount',
                'io.paid as invoice_paid',
                'spc.id as detail_id',
                'spc.amount as allocated_amount',
                'pcm.voucher_no as receipt_voucher_no',
                DB::raw("'App/Van Collection' as source")
            )
            ->get();

        $this->renderTable($advanceCases, ['invoice_outstanding_id', 'invoice_no', 'customer_id', 'store_id', 'invoice_amount', 'invoice_paid', 'allocated_amount', 'advance_group_cheque_collection_id']);
        $this->newLine();
        $this->renderTable($appCases, ['invoice_outstanding_id', 'invoice_no', 'customer_id', 'store_id', 'invoice_amount', 'invoice_paid', 'allocated_amount', 'receipt_voucher_no']);

        $this->newLine();
        $totalCases = $webCases->count() + $advanceCases->count() + $appCases->count();
        $affectedInvoices = collect()
            ->merge($webCases->pluck('invoice_outstanding_id'))
            ->merge($advanceCases->pluck('invoice_outstanding_id'))
            ->merge($appCases->pluck('invoice_outstanding_id'))
            ->unique();

        $this->info("Total allocation rows found: {$totalCases}, across {$affectedInvoices->count()} distinct cancelled invoice(s).");
        $this->info('No data was changed. Review the cases above before deciding on a correction approach for each.');
    }

    private function renderTable($rows, $columns)
    {
        if ($rows->isEmpty()) {
            $this->info('None found.');
            return;
        }

        $this->table($columns, $rows->map(fn($r) => collect($r)->only($columns)->all())->all());
    }
}
