<?php

namespace App\Console\Commands;

use App\Models\GoodsOut;
use App\Services\SalesInvoicePosting as P;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * (2026-11-18) Test for the shared sales invoice posting (App\Services\SalesInvoicePosting).
 * Posts an existing invoice again inside a transaction that is ALWAYS rolled back, and compares the legs
 * with what is in the ledger for it now, per account. Nothing is saved.
 *
 *   php artisan sales:posting-dryrun SI0452 --store=9                 ERP invoice: should say SAME
 *   php artisan sales:posting-dryrun SI0452 --store=9 --fill-costs    app invoice: shows the COGS / inventory legs it would add
 */
class SalesPostingDryRun extends Command
{
    protected $signature = 'sales:posting-dryrun {invoice_no} {--store= : store id (invoice numbers repeat across stores)} {--fill-costs : work the line costs out again first, as the app posting does} {--return : a van sales return (goods_out_return) instead of an invoice} {--with-cost : for a return: include the inventory / COGS legs even if it is not approved yet} {--receipt : an app receipt (payment_collection_master, RV no) instead of an invoice}';
    protected $description = 'Re-post one sales invoice in a rolled-back transaction and compare with its ledger rows. Read-only.';

    public function handle(): int
    {
        if ($this->option('return')) return $this->returnRun();
        if ($this->option('receipt')) return $this->receiptRun();
        $q = GoodsOut::where('invoice_no', $this->argument('invoice_no'));
        if ($this->option('store')) $q->where('store_id', (int) $this->option('store'));
        $masters = $q->get();
        if ($masters->count() !== 1) {
            $this->error($masters->isEmpty() ? 'Invoice not found.' : 'That number is in ' . $masters->count() . ' stores: add --store=ID.');
            return self::FAILURE;
        }
        $master = $masters->first();

        $types = ['Invoice', 'COGS', 'Inventory'];
        $now = DB::table('account_transactions')
            ->where('transaction_id', $master->id)->where('store_id', $master->store_id)
            ->where('reference_no', $master->invoice_no)
            ->whereIn('transaction_type', $types)->whereNull('deleted_at')
            ->groupBy('account_id')
            ->select('account_id', DB::raw('ROUND(SUM(dr),4) dr'), DB::raw('ROUND(SUM(cr),4) cr'))
            ->get()->keyBy('account_id');

        $group = -1 * (int) (microtime(true) * 1000 % 1000000000);   // never a real group number; rolled back anyway
        $new = collect();
        $error = null;
        DB::beginTransaction();
        try {
            $master->refresh();
            $dec = P::invoiceDecimals($master);
            if ($this->option('fill-costs')) P::fillLineCosts($master, $dec);
            P::post($master, $dec, $master->if_vat, $group, true, $master->user_id);
            $new = DB::table('account_transactions')->where('group_no', $group)
                ->groupBy('account_id')
                ->select('account_id', DB::raw('ROUND(SUM(dr),4) dr'), DB::raw('ROUND(SUM(cr),4) cr'))
                ->get()->keyBy('account_id');
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        } finally {
            DB::rollBack();
        }

        $this->line("Invoice {$master->invoice_no} (id {$master->id}, store {$master->store_id}, {$master->bill_type}, " . $master->in_date . ')');
        if ($error) {
            $this->error('The shared posting refuses it: ' . $error);
            return self::FAILURE;
        }

        $names = DB::table('account_heads')->whereIn('id', $now->keys()->merge($new->keys())->unique())->pluck('name', 'id');
        $rows = [];
        $same = true;
        foreach ($now->keys()->merge($new->keys())->unique()->sort() as $acc) {
            $a = $now[$acc] ?? null;
            $b = $new[$acc] ?? null;
            $net = fn ($r) => $r ? round((float) $r->dr - (float) $r->cr, 4) : 0.0;
            $ok = abs($net($a) - $net($b)) < 0.00005;
            $same = $same && $ok;
            $rows[] = [$acc, html_entity_decode((string) ($names[$acc] ?? '?'), ENT_QUOTES),
                $a ? $a->dr . ' / ' . $a->cr : '-', $b ? $b->dr . ' / ' . $b->cr : '-', $ok ? 'same' : 'DIFFERENT'];
        }
        $this->table(['account', 'name', 'ledger now (dr / cr)', 'shared posting (dr / cr)', ''], $rows);
        $this->line($same ? 'SAME: the shared posting gives exactly the ledger rows this invoice has.' : 'DIFFERENT: see the rows marked above.');
        $this->line('Nothing was saved (rolled back).');
        return self::SUCCESS;
    }

    /** (2026-11-18) the same check for a van sales return (App\Services\SalesReturnPosting). */
    private function returnRun(): int
    {
        $q = \App\Models\GoodsOutReturn::where('invoice_no', $this->argument('invoice_no'));
        if ($this->option('store')) $q->where('store_id', (int) $this->option('store'));
        $rets = $q->get();
        if ($rets->count() !== 1) {
            $this->error($rets->isEmpty() ? 'Return not found.' : 'That number is in ' . $rets->count() . ' stores: add --store=ID.');
            return self::FAILURE;
        }
        $ret = $rets->first();
        $now = DB::table('account_transactions')
            ->where('transaction_id', $ret->id)->where('store_id', $ret->store_id)
            ->where('reference_no', $ret->invoice_no)->whereNull('deleted_at')
            ->groupBy('account_id')
            ->select('account_id', DB::raw('ROUND(SUM(dr),4) dr'), DB::raw('ROUND(SUM(cr),4) cr'))
            ->get()->keyBy('account_id');

        $group = -1 * (int) (microtime(true) * 1000 % 1000000000);
        $new = collect();
        $error = null;
        DB::beginTransaction();
        try {
            \App\Services\SalesReturnPosting::post($ret, $group, $ret->user_id, $this->option('with-cost') ? true : null);
            $new = DB::table('account_transactions')->where('group_no', $group)
                ->groupBy('account_id')
                ->select('account_id', DB::raw('ROUND(SUM(dr),4) dr'), DB::raw('ROUND(SUM(cr),4) cr'))
                ->get()->keyBy('account_id');
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        } finally {
            DB::rollBack();
        }

        $this->line("Return {$ret->invoice_no} (id {$ret->id}, store {$ret->store_id}, status {$ret->status}" . ((int) $ret->status === 2 ? ' approved' : ' not approved') . ', ' . $ret->in_date . ')');
        if ($error) {
            $this->error('The shared posting refuses it: ' . $error);
            return self::FAILURE;
        }
        $names = DB::table('account_heads')->whereIn('id', $now->keys()->merge($new->keys())->unique())->pluck('name', 'id');
        $rows = [];
        $same = true;
        foreach ($now->keys()->merge($new->keys())->unique()->sort() as $acc) {
            $a = $now[$acc] ?? null;
            $b = $new[$acc] ?? null;
            $net = fn ($r) => $r ? round((float) $r->dr - (float) $r->cr, 4) : 0.0;
            $ok = abs($net($a) - $net($b)) < 0.00005;
            $same = $same && $ok;
            $rows[] = [$acc, html_entity_decode((string) ($names[$acc] ?? '?'), ENT_QUOTES),
                $a ? $a->dr . ' / ' . $a->cr : '-', $b ? $b->dr . ' / ' . $b->cr : '-', $ok ? 'same' : 'DIFFERENT'];
        }
        $this->table(['account', 'name', 'ledger now (dr / cr)', 'shared posting (dr / cr)', ''], $rows);
        $this->line($same ? 'SAME: the shared posting gives exactly the ledger rows this return has.' : 'DIFFERENT: see the rows marked above.');
        $this->line('Nothing was saved (rolled back).');
        return self::SUCCESS;
    }

    /** (2026-11-18) the same check for an app receipt (App\Services\ReceiptPosting). */
    private function receiptRun(): int
    {
        $q = \App\Models\PaymentCollectionMaster::where('voucher_no', $this->argument('invoice_no'));
        if ($this->option('store')) $q->where('store_id', (int) $this->option('store'));
        $rows = $q->get();
        if ($rows->count() !== 1) {
            $this->error($rows->isEmpty() ? 'Receipt not found.' : 'That number is in ' . $rows->count() . ' stores: add --store=ID.');
            return self::FAILURE;
        }
        $m = $rows->first();
        $now = DB::table('account_transactions')
            ->where('transaction_id', $m->id)->where('store_id', $m->store_id)
            ->where('reference_no', $m->voucher_no)->whereIn('transaction_type', ['PaymentCollection', 'Receipt'])->whereNull('deleted_at')
            ->groupBy('account_id')
            ->select('account_id', DB::raw('ROUND(SUM(dr),4) dr'), DB::raw('ROUND(SUM(cr),4) cr'))
            ->get()->keyBy('account_id');
        $group = -1 * (int) (microtime(true) * 1000 % 1000000000);
        $new = collect();
        $error = null;
        DB::beginTransaction();
        try {
            \App\Services\ReceiptPosting::post($m, $group, ['user_id' => $m->user_id]);
            $new = DB::table('account_transactions')->where('group_no', $group)
                ->groupBy('account_id')
                ->select('account_id', DB::raw('ROUND(SUM(dr),4) dr'), DB::raw('ROUND(SUM(cr),4) cr'))
                ->get()->keyBy('account_id');
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        } finally {
            DB::rollBack();
        }
        $this->line("Receipt {$m->voucher_no} (id {$m->id}, store {$m->store_id}, {$m->collection_type}, status {$m->status}, {$m->in_date})");
        if ($error) {
            $this->error('The shared posting refuses it: ' . $error);
            return self::FAILURE;
        }
        $names = DB::table('account_heads')->whereIn('id', $now->keys()->merge($new->keys())->unique())->pluck('name', 'id');
        $out = [];
        $same = true;
        foreach ($now->keys()->merge($new->keys())->unique()->sort() as $acc) {
            $a = $now[$acc] ?? null;
            $b = $new[$acc] ?? null;
            $net = fn ($r) => $r ? round((float) $r->dr - (float) $r->cr, 4) : 0.0;
            $ok = abs($net($a) - $net($b)) < 0.00005;
            $same = $same && $ok;
            $out[] = [$acc, html_entity_decode((string) ($names[$acc] ?? '?'), ENT_QUOTES), $a ? $a->dr . ' / ' . $a->cr : '-', $b ? $b->dr . ' / ' . $b->cr : '-', $ok ? 'same' : 'DIFFERENT'];
        }
        $this->table(['account', 'name', 'ledger now (dr / cr)', 'shared posting (dr / cr)', ''], $out);
        $this->line($same ? 'SAME: the shared posting gives exactly the ledger rows this receipt has.' : 'DIFFERENT: see the rows marked above.');
        $this->line('Nothing was saved (rolled back).');
        return self::SUCCESS;
    }
}
