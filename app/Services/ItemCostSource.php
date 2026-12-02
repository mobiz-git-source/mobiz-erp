<?php

namespace App\Services;

use App\Models\MaterialCost;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Item cost when there is no production cost (2026-11-11).
 *
 * Each cost is read from its own document:
 *  - purchase: the LAST confirmed purchase line of the item, NET of line +
 *    header discounts, excluding VAT (purchase_detail.discounted_taxable / qty);
 *  - VAS: the confirmed VAS output line (vas_produced_products.unit_cost);
 *  - manual: material_costs, which now holds ONLY manual (opening) entries.
 * The purchase and VAS rows that used to be copied into material_costs are
 * soft-deleted.
 *
 * Rule (same as before): the latest cost dated on/before the date; when there
 * is none, the first one after it. Same date: manual > VAS > purchase.
 *
 * row() returns a MaterialCost-shaped object so existing callers keep working:
 * item_id, unit_id, in_date, current_wac (= unit cost), reference_type
 * ('purchase' | 'vas' | manual ...), purchase_id, vas_id, doc_no (purchase /
 * VAS number), purchase (->invoice_no), id (material_costs.id, NULL for a
 * purchase / VAS line).
 */
class ItemCostSource
{
    /**
     * Net unit cost of a purchase line, before VAT (posted, after discounts).
     * No fallback on a 0 posted value on purpose: such a line is a data
     * problem and must show up as "no cost", not be hidden (2026-11-11).
     */
    private const NET_UNIT_SQL = 'COALESCE(pd.discounted_taxable, pd.taxable, pd.quantity * pd.rate) / pd.quantity';

    /**
     * Live purchase lines joined to their purchase (alias pd / p). Editing a
     * purchase soft-deletes its old lines and inserts new ones, so raw
     * queries must skip deleted lines or they count every old version
     * (2026-11-11: purchases showed 2x / 4x their real lines).
     */
    public static function purchaseLines()
    {
        static $soft = null;
        $soft ??= Schema::hasColumn('purchase_detail', 'deleted_at');
        return DB::table('purchase_detail as pd')->join('purchase as p', 'p.id', '=', 'pd.purchase_id')
            ->when($soft, fn ($q) => $q->whereNull('pd.deleted_at'));
    }

    public static function row(int $itemId, int $storeId, $date, bool $forward = true): ?MaterialCost
    {
        $next = Carbon::parse($date)->addDay()->toDateString();

        $before = self::pick([self::purchaseLine($itemId, $storeId, '<', $next, 'desc'),
                              self::vasLine($itemId, $storeId, '<', $next, 'desc'),
                              self::manualRow($itemId, $storeId, '<', $next, 'desc')], true);
        if ($before || !$forward) {
            return $before;
        }
        return self::pick([self::purchaseLine($itemId, $storeId, '>=', $next, 'asc'),
                           self::vasLine($itemId, $storeId, '>=', $next, 'asc'),
                           self::manualRow($itemId, $storeId, '>=', $next, 'asc')], false);
    }

    /** Is there any cost (purchase, VAS or manual) dated on/before $date? */
    public static function existsOnOrBefore(int $itemId, int $storeId, $date, ?int $exceptPurchaseId = null, ?int $exceptManualId = null): bool
    {
        $next = Carbon::parse($date)->addDay()->toDateString();
        return self::purchaseQuery($itemId, $storeId)->where('p.in_date', '<', $next)
                ->when($exceptPurchaseId, fn ($q) => $q->where('p.id', '!=', $exceptPurchaseId))->exists()
            || self::vasQuery($itemId, $storeId)->where('v.vas_date', '<', $next)->exists()
            || self::manualQuery($itemId, $storeId)->where('in_date', '<', $next)
                ->when($exceptManualId, fn ($q) => $q->where('id', '!=', $exceptManualId))->exists();
    }

    /**
     * All cost rows of these items, grouped by item_id, oldest first (for
     * batch callers that resolve many dates in memory). Each row:
     * id, item_id, unit_id, current_wac, reference_type, purchase_id,
     * invoice_no, in_date (Y-m-d).
     */
    public static function preload(array $itemIds, int $storeId): Collection
    {
        if (!$itemIds) {
            return collect();
        }
        $purchases = self::purchaseLines()
            ->whereIn('pd.item_id', $itemIds)->where('p.store_id', $storeId)->where('p.status', 2)
            ->where('pd.quantity', '>', 0)->whereRaw(self::NET_UNIT_SQL . ' > 0')
            ->get([DB::raw('NULL as id'), 'pd.item_id', 'pd.unit as unit_id', DB::raw(self::NET_UNIT_SQL . ' as current_wac'),
                   DB::raw("'purchase' as reference_type"), 'p.id as purchase_id', DB::raw('NULL as vas_id'), 'p.invoice_no', 'p.in_date', 'pd.id as seq', DB::raw('0 as prio')]);
        $vas = DB::table('vas_produced_products as vp')->join('vas as v', 'v.id', '=', 'vp.vas_id')
            ->whereIn('vp.product_id', $itemIds)->where('v.store_id', $storeId)->where('v.status', 2)
            ->whereNull('vp.deleted_at')->where('vp.unit_cost', '>', 0)
            ->get([DB::raw('NULL as id'), 'vp.product_id as item_id', 'vp.unit_id', 'vp.unit_cost as current_wac',
                   DB::raw("'vas' as reference_type"), DB::raw('NULL as purchase_id'), 'v.id as vas_id', 'v.invoice_no', 'v.vas_date as in_date', 'vp.id as seq', DB::raw('1 as prio')]);
        $manual = DB::table('material_costs')->whereIn('item_id', $itemIds)->where('store_id', $storeId)
            ->where('current_wac', '>', 0)->whereNull('deleted_at')->whereNull('purchase_id')->whereNull('vas_id')
            ->get(['id', 'item_id', 'unit_id', 'current_wac', 'reference_type', 'purchase_id', 'vas_id', DB::raw('NULL as invoice_no'), 'in_date', 'id as seq', DB::raw('2 as prio')]);

        return $purchases->concat($vas)->concat($manual)
            ->each(function ($r) { $r->in_date = substr((string) $r->in_date, 0, 10); $r->current_wac = (float) $r->current_wac; })
            ->sortBy([['in_date', 'asc'], ['prio', 'asc'], ['seq', 'asc']])
            ->groupBy('item_id')
            ->map(fn ($g) => $g->values());
    }

    /**
     * One cost row per item as of $date (same rule as row(): latest on/before,
     * else the first after), for batch callers. Keyed by item_id; rows as in
     * preload(). Use '2999-12-31' for "latest on file".
     */
    public static function latestFor(array $itemIds, int $storeId, $date): Collection
    {
        $d = Carbon::parse($date)->toDateString();
        return self::preload($itemIds, $storeId)->map(function ($rows) use ($d) {
            $best = null;
            foreach ($rows as $r) {
                if ($r->in_date <= $d) { $best = $r; continue; }
                return $best ?? $r;
            }
            return $best;
        })->filter();
    }

    /** Label stored in cost_source: Purchase#PI0001, VAS#VS0001 or MaterialCost#12. */
    public static function label($row): string
    {
        $no = $row->doc_no ?? ($row->invoice_no ?? null);
        if (($row->reference_type ?? null) === 'vas' && $no) {
            return "VAS#{$no}";
        }
        if ($row->purchase_id ?? null) {
            $no = optional($row->purchase ?? null)->invoice_no ?? $no;
            if ($no) return "Purchase#{$no}";
        }
        return "MaterialCost#{$row->id}";
    }

    // ------------------------------------------------------------------

    private static function purchaseQuery(int $itemId, int $storeId)
    {
        return self::purchaseLines()
            ->where('pd.item_id', $itemId)->where('p.store_id', $storeId)->where('p.status', 2)
            ->where('pd.quantity', '>', 0)->whereRaw(self::NET_UNIT_SQL . ' > 0');
    }

    private static function vasQuery(int $itemId, int $storeId)
    {
        return DB::table('vas_produced_products as vp')->join('vas as v', 'v.id', '=', 'vp.vas_id')
            ->where('vp.product_id', $itemId)->where('v.store_id', $storeId)->where('v.status', 2)
            ->whereNull('vp.deleted_at')->where('vp.unit_cost', '>', 0);
    }

    private static function manualQuery(int $itemId, int $storeId)
    {
        return MaterialCost::where('item_id', $itemId)->where('store_id', $storeId)
            ->where('current_wac', '>', 0)->whereNull('deleted_at')->whereNull('purchase_id')->whereNull('vas_id');
    }

    private static function vasLine(int $itemId, int $storeId, string $op, string $next, string $dir)
    {
        return self::vasQuery($itemId, $storeId)->where('v.vas_date', $op, $next)
            ->orderBy('v.vas_date', $dir)->orderBy('vp.id', $dir)
            ->first(['vp.id as line_id', 'vp.product_id as item_id', 'vp.unit_id', 'vp.actual_quantity as quantity',
                     'v.id as vas_id', 'v.invoice_no', 'v.vas_date as in_date', 'vp.unit_cost']);
    }

    private static function purchaseLine(int $itemId, int $storeId, string $op, string $next, string $dir)
    {
        return self::purchaseQuery($itemId, $storeId)->where('p.in_date', $op, $next)
            ->orderBy('p.in_date', $dir)->orderBy('pd.id', $dir)
            ->first(['pd.id as line_id', 'pd.item_id', 'pd.unit as unit_id', 'pd.quantity', 'p.id as purchase_id', 'p.invoice_no', 'p.in_date',
                     DB::raw(self::NET_UNIT_SQL . ' as unit_cost')]);
    }

    private static function manualRow(int $itemId, int $storeId, string $op, string $next, string $dir): ?MaterialCost
    {
        return self::manualQuery($itemId, $storeId)->where('in_date', $op, $next)
            ->orderBy('in_date', $dir)->orderBy('id', $dir)->first();
    }

    /**
     * Latest (backward) / earliest (forward) of [purchase line, VAS line,
     * manual row]; same date -> manual, then VAS, then purchase.
     */
    private static function pick(array $c, bool $backward): ?MaterialCost
    {
        [$purchase, $vas, $manual] = $c;
        $best = null; $bestDate = null; $bestPrio = -1;
        foreach ([[$purchase, 0], [$vas, 1], [$manual, 2]] as [$r, $prio]) {
            if (!$r) continue;
            $d = substr((string) $r->in_date, 0, 10);
            $better = $best === null
                || ($backward ? $d > $bestDate : $d < $bestDate)
                || ($d === $bestDate && $prio > $bestPrio);
            if ($better) { $best = $r; $bestDate = $d; $bestPrio = $prio; }
        }
        if ($best === null || $best instanceof MaterialCost) {
            return $best;
        }

        $isVas = $bestPrio === 1;
        $row = new MaterialCost();
        $row->forceFill([
            'id'             => null,
            'item_id'        => (int) $best->item_id,
            'unit_id'        => $best->unit_id,
            'purchase_id'    => $isVas ? null : (int) $best->purchase_id,
            'vas_id'         => $isVas ? (int) $best->vas_id : null,
            'in_date'        => $best->in_date,
            'quantity'       => (float) $best->quantity,
            'current_wac'    => round((float) $best->unit_cost, 6),
            'entry_type'     => $isVas ? 'vas' : MaterialCost::ENTRY_SYSTEM,
            'reference_type' => $isVas ? 'vas' : 'purchase',
        ]);
        $row->doc_no = $best->invoice_no;
        $row->source_line_id = (int) $best->line_id;
        $row->setRelation('purchase', $isVas ? null : (object) ['id' => (int) $best->purchase_id, 'invoice_no' => $best->invoice_no]);
        return $row;
    }
}
