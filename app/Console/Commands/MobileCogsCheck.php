<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\SalesInvoicePosting as P;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * (2026-11-18) Before switching the app to the ERP's invoice posting (MOBILE_SHARED_INVOICE_POSTING=true):
 * lists every product / unit sold from the app (van and POS invoices) in the last N days that the new posting
 * would refuse -- no cost found as of today, or no COGS / Inventory GL in Product Setup -- so they can be fixed
 * first. Read-only: changes nothing.
 *
 *   php artisan mobile:cogs-check
 *   php artisan mobile:cogs-check --days=90 --store=9
 */
class MobileCogsCheck extends Command
{
    protected $signature = 'mobile:cogs-check {--days=60 : look at app sales of the last N days} {--store= : one store only}';
    protected $description = 'Products sold from the app that the ERP invoice posting would refuse (no cost / no COGS or Inventory GL). Read-only.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $from = now()->subDays((int) ($days))->toDateString();
        $today = now()->toDateString();

        $q = DB::table('goods_out_detail as d')
            ->join('goods_out as m', 'm.id', '=', 'd.goods_out_id')
            ->whereIn('m.bill_type', ['VAN', 'POS'])
            ->whereNull('m.deleted_at')->whereNull('d.deleted_at')
            ->where('m.in_date', '>=', $from)
            ->where('d.product_type', '>', 0)
            ->where('d.quantity', '>', 0)
            ->groupBy('m.store_id', 'd.item_id', 'd.unit')
            ->select('m.store_id', 'd.item_id', 'd.unit', DB::raw('COUNT(*) as lines_sold'), DB::raw('MAX(m.in_date) as last_sold'));
        if ($this->option('store')) {
            $q->where('m.store_id', (int) $this->option('store'));
        }
        $rows = $q->orderBy('m.store_id')->get();

        // the app posts nothing to the ledger for a store with account posting off, so the switch cannot refuse its sales
        $posting = DB::table('store_settings')->pluck('account_posting', 'store_id');
        $off = $rows->filter(fn ($r) => ($posting[$r->store_id] ?? null) !== 'Yes');
        $rows = $rows->reject(fn ($r) => ($posting[$r->store_id] ?? null) !== 'Yes')->values();
        if ($off->isNotEmpty()) {
            $this->line('Skipped (account posting is off, nothing is posted for their sales): store ' . $off->pluck('store_id')->unique()->sort()->implode(', ')
                . ' (' . $off->count() . ' product/unit combinations).');
        }

        $problems = [];
        foreach ($rows as $r) {
            $product = Product::find($r->item_id);
            if (!$product) {
                $problems[] = [$r->store_id, $r->item_id, '-', $r->unit, $r->lines_sold, $r->last_sold, 'product not found'];
                continue;
            }
            if (!P::isCogsRequired($product, $r->store_id)) continue;   // product type posts no COGS
            $why = [];
            $source = null;
            if (P::unitCost($r->item_id, $r->unit, $r->store_id, $today, $source) <= 0) {
                $why[] = 'no cost (' . ($source ?: 'Unresolved') . ')';
            }
            if (!P::cogsGL($product, $r->store_id)) $why[] = 'no COGS GL for product type "' . ($product->product_type ?: '-') . '"';
            if (!P::inventoryGL($product, $r->store_id)) $why[] = 'no Inventory GL for product type "' . ($product->product_type ?: '-') . '"';
            if (!$product->revenue_gl_id) $why[] = 'no Revenue GL';
            if ($why) {
                $unit = DB::table('units')->where('id', $r->unit)->value('name') ?? $r->unit;
                $problems[] = [$r->store_id, $r->item_id, html_entity_decode((string) $product->name, ENT_QUOTES), $unit, $r->lines_sold, $r->last_sold, implode('; ', $why)];
            }
        }

        $this->info(count($rows) . ' product/unit combinations sold from the app since ' . $from . ' in stores with account posting on.');
        if (!$problems) {
            $this->info('All of them would post: cost found and GLs set. Safe to switch on MOBILE_SHARED_INVOICE_POSTING.');
            return self::SUCCESS;
        }
        $this->warn(count($problems) . ' would be refused (the app would show the reason and save nothing):');
        $this->table(['store', 'item id', 'product', 'unit', 'lines', 'last sold', 'problem'], $problems);
        return self::FAILURE;
    }
}
