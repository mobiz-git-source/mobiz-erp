<?php

namespace App\Services;

use App\Models\ProductStandardMargin;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Minimum Selling Price report.
 *
 * Rates are per product+unit (a product sold in both KG and Box gets two
 * rows, each with its own Cost / WTD AVG SP / Minimum Selling Price).
 *
 *   - WTD AVG SP is PERIOD-bound: total Invoice revenue / total quantity
 *     sold for that product+unit within [from_date, to_date], counting
 *     only CONFIRMED goods_out records (go.status = 2; 1=Draft, 3=Cancel).
 *     Same join shape as SalesMarginReportService::buildQuery(), grouped
 *     by product+unit instead of by invoice line. Base Unit WTD AVG SP is
 *     the same figure converted into the product's base unit, using the
 *     same qty-ratio conversion as Cost.
 *
 *   - Cost + Cost Ref are NOT period-bound — always the latest cost on
 *     file, same source/fallback order as
 *     SalesMarginReportService::attachWeightedAvgCogs():
 *       1. production_master (status=2, production_cost>0), latest by
 *          in_date -> unit cost = production_cost / quantity,
 *          ref = invoice_no
 *       2. Fallback: last confirmed purchase (net of discounts) or manual /
 *          VAS material cost -- App\Services\ItemCostSource (2026-11-11)
 *          -> ref = purchase invoice_no / "Manual Entry" / "MC#{id}"
 *     Converted to the row's own unit via product_detail's unit->qty map
 *     when the cost source's unit differs (same conversion approach as
 *     the original service). If no cost can be resolved for a
 *     product+unit at all, that row is dropped from the report entirely.
 *
 * ── FORMULAS ─────────────────────────────────────────────────────────────
 *   Current Margin   = WTD AVG SP − Cost
 *   C. Margin %       = (WTD AVG SP − Cost) / WTD AVG SP
 *   Minimum Selling Price = Cost / (1 − Standard Margin %)
 *
 * ── BASE UNIT ────────────────────────────────────────────────────────────
 * A product's base unit is the product_detail row where base_unit = 'YES'
 * (confirmed against GoodsOutController, e.g. ~line 1555). Base Unit
 * Minimum Selling Price uses the same Cost source as the row's own unit,
 * converted into the base unit instead — same qty-ratio conversion
 * GoodsOutController uses (~line 2995-3008), via convertUnitCost() below.
 */
class MinimumSellingPriceReportService
{
    /**
     * @throws \InvalidArgumentException if from/to date are missing.
     * @return Collection<int, object>
     */
    public function buildReport(int $storeId, ?string $fromDate, ?string $toDate, ?string $search = null): Collection
    {
        if (empty($fromDate) || empty($toDate)) {
            throw new \InvalidArgumentException('Both from_date and to_date are required.');
        }

        // 1. Per product+unit Weighted Average Selling Price over the
        //    period (this also determines which product+unit rows are
        //    candidates: only things actually sold in the period).
        $salesTotals = $this->productUnitSalesTotals($storeId, $fromDate, $toDate, $search);

        if ($salesTotals->isEmpty()) {
            return collect();
        }

        $productIds = $salesTotals->pluck('product_id')->map(fn ($v) => (int) $v)->unique()->values()->all();

        $unitNames = DB::table('units')->pluck('name', 'id');

        // product_id => base unit id, from the product_detail row flagged
        // base_unit = 'YES' for that product.
        $baseUnitByProduct = DB::table('product_detail')
            ->whereIn('product_id', $productIds)
            ->where('base_unit', 'YES')
            ->whereNull('deleted_at')
            ->pluck('unit', 'product_id');

        // product_id => {unit => qty} conversion map, needed here (in
        // addition to inside resolveLatestCosts()) to convert WTD AVG SP
        // into the base unit the same way cost gets converted.
        $unitQtyByProduct = DB::table('product_detail')
            ->whereIn('product_id', $productIds)
            ->whereNull('deleted_at')
            ->get(['product_id', 'unit', 'qty'])
            ->groupBy('product_id')
            ->map(fn ($items) => $items->pluck('qty', 'unit'));

        // 2. Latest cost (no date bound) per product+unit pair actually
        //    needed, converted into each row's own unit AND into that
        //    product's base unit.
        $pairs = $salesTotals->map(fn ($s) => ['product_id' => (int) $s->product_id, 'unit_id' => (int) $s->unit_id]);
        $costs = $this->resolveLatestCosts($storeId, $productIds, $pairs, $baseUnitByProduct);

        // 3. Saved standard margins for these products (one per product,
        //    shared across all of that product's unit rows).
        $standardMargins = ProductStandardMargin::query()
            ->where('store_id', $storeId)
            ->whereIn('product_id', $productIds)
            ->get()
            ->keyBy('product_id');

        // 4. Assemble rows, dropping anything with no resolvable cost.
        $rows = $salesTotals
            ->map(function ($sale) use ($costs, $standardMargins, $unitNames, $baseUnitByProduct, $unitQtyByProduct) {
                $productId = (int) $sale->product_id;
                $unitId = (int) $sale->unit_id;
                $costInfo = $costs->get($productId . '_' . $unitId);

                if ($costInfo === null) {
                    return null; // no cost found for this product+unit -> exclude
                }

                $marginRow = $standardMargins->get($productId);
                $cost = $costInfo['unit_cost'];
                $costRef = $costInfo['cost_ref'];
                $baseUnitId = $baseUnitByProduct->get($productId);
                $baseUnitCost = $costInfo['base_unit_cost'] ?? null;

                $wtdAvgSp = ($sale->total_qty > 0)
                    ? round($sale->total_revenue / $sale->total_qty, 2)
                    : null;

                $baseUnitWtdAvgSp = ($wtdAvgSp !== null && $baseUnitId !== null)
                    ? $this->convertUnitCost($wtdAvgSp, $unitId, (int) $baseUnitId, $unitQtyByProduct->get($productId) ?? collect())
                    : null;

                $standardMargin = $marginRow?->standard_margin !== null ? (float) $marginRow->standard_margin : null;

                $currentMargin = ($wtdAvgSp !== null) ? round($wtdAvgSp - $cost, 2) : null;
                $currentMarginPct = ($wtdAvgSp !== null && $wtdAvgSp != 0)
                    ? round((($wtdAvgSp - $cost) / $wtdAvgSp) * 100, 2)
                    : null;

                return (object) [
                    'product_id' => $productId,
                    'product_name' => $sale->product_name,
                    'unit_id' => $unitId,
                    'unit_name' => $unitNames->get($unitId) ?? $unitId,
                    'cost' => round($cost, 2),
                    'cost_ref' => $costRef,
                    'wtd_avg_sp' => $wtdAvgSp,
                    'base_unit_wtd_avg_sp' => $baseUnitWtdAvgSp !== null ? round($baseUnitWtdAvgSp, 2) : null,
                    'current_margin' => $currentMargin,
                    'current_margin_pct' => $currentMarginPct,
                    'standard_margin' => $standardMargin,
                    'minimum_selling_price' => $this->calculateMinimumSellingPrice($cost, $standardMargin),
                    'base_unit_name' => $baseUnitId !== null ? ($unitNames->get($baseUnitId) ?? $baseUnitId) : null,
                    'base_unit_cost' => $baseUnitCost !== null ? round($baseUnitCost, 2) : null,
                    'base_unit_minimum_selling_price' => $this->calculateMinimumSellingPrice($baseUnitCost, $standardMargin),
                ];
            })
            ->filter()
            ->sortBy('product_name')
            ->values();

        return $rows;
    }

    public function calculateMinimumSellingPrice(?float $cost, ?float $standardMarginPct): ?float
    {
        if ($cost === null || $standardMarginPct === null) {
            return null;
        }

        if ($standardMarginPct >= 100) {
            return null;
        }

        return round($cost / (1 - ($standardMarginPct / 100)), 2);
    }

    /**
     * Save (create or update) the standard margin for a product. The
     * margin applies to every unit row of that product; the browser
     * recalculates each visible row's Minimum Selling Price locally
     * (it already has that row's own Cost), so this only needs to
     * persist the value and hand back a confirmed number.
     */
    public function saveStandardMargin(int $storeId, int $productId, float $standardMarginPct, ?int $userId = null): float
    {
        $margin = ProductStandardMargin::updateOrCreate(
            ['product_id' => $productId, 'store_id' => $storeId],
            ['standard_margin' => $standardMarginPct, 'updated_by' => $userId]
        );

        return (float) $margin->standard_margin;
    }

    /**
     * Per product+unit Weighted Average Selling Price inputs: total
     * Invoice revenue and total quantity sold over the date range. Same
     * join shape as SalesMarginReportService::buildQuery(), grouped by
     * product+unit instead of by invoice line.
     */
    protected function productUnitSalesTotals(int $storeId, string $fromDate, string $toDate, ?string $search): Collection
    {
        $query = DB::table('goods_out as go')
            ->join('goods_out_detail as gdo', function ($j) {
                $j->on('gdo.goods_out_id', '=', 'go.id')
                  ->whereNull('gdo.deleted_at');
            })
            ->join('products as p', function ($j) {
                $j->on('p.id', '=', 'gdo.item_id')
                  ->whereNull('p.deleted_at');
            })
            ->join('product_setup as ps', function ($j) use ($storeId) {
                $j->on('ps.store_id', '=', 'go.store_id')
                  ->where('ps.is_active', 1)
                  ->where('ps.cogs_required', 1)
                  ->whereRaw(
                      'LOWER(TRIM(ps.name COLLATE utf8mb4_unicode_ci)) = LOWER(TRIM(p.product_type COLLATE utf8mb4_unicode_ci))'
                  );
            })
            ->leftJoin('account_transactions as at', function ($j) {
                $j->on('at.goods_out_detail_id', '=', 'gdo.id')
                  ->whereNull('at.deleted_at')
                  ->where('at.transaction_type', 'Invoice');
            })
            ->whereNull('go.deleted_at')
            ->where('go.store_id', $storeId)
            ->where('go.status', 2) // confirmed invoices only (1=Draft, 2=Confirm, 3=Cancel)
            ->whereDate('go.in_date', '>=', $fromDate)
            ->whereDate('go.in_date', '<=', $toDate);

        if (!empty($search)) {
            $query->where('p.name', 'LIKE', "%{$search}%");
        }

        return $query
            ->groupBy('gdo.item_id', 'gdo.unit', 'p.name')
            ->select(
                'gdo.item_id as product_id',
                'gdo.unit as unit_id',
                'p.name as product_name',
                DB::raw('COALESCE(SUM(gdo.quantity), 0) as total_qty'),
                DB::raw("COALESCE(SUM(CASE WHEN at.cr IS NOT NULL THEN at.cr ELSE 0 END), 0) as total_revenue")
            )
            ->get();
    }

    /**
     * Latest cost (no date bound) per product, converted into each
     * requested unit. Same fallback order and unit-conversion approach
     * as SalesMarginReportService::attachWeightedAvgCogs(), but always
     * picking the single most recent record per product rather than the
     * one nearest to a specific sale date.
     *
     * @param int[] $productIds
     * @param Collection<int, array{product_id:int, unit_id:int}> $pairs product+unit combinations actually needed
     * @param Collection<int, int> $baseUnitByProduct product_id => base unit id
     * @return Collection<string, array{unit_cost: float, cost_ref: string, base_unit_cost: ?float}> keyed by "{product_id}_{unit_id}"
     */
    protected function resolveLatestCosts(int $storeId, array $productIds, Collection $pairs, Collection $baseUnitByProduct): Collection
    {
        // Latest production_master row per product (already ordered desc,
        // so the first row of each group is the latest one).
        $productionLatest = DB::table('production_master')
            ->whereIn('product_id', $productIds)
            ->where('store_id', $storeId)
            ->where('status', 2)
            ->whereNull('deleted_at')
            ->where('production_cost', '>', 0)
            ->orderByDesc('in_date')
            ->get(['product_id', 'invoice_no', 'unit', 'production_cost', 'quantity', 'in_date'])
            ->groupBy('product_id')
            ->map(fn ($rows) => $rows->first());

        $materialLatest = ItemCostSource::latestFor($productIds, $storeId, '2999-12-31');

        $unitQtyByProduct = DB::table('product_detail')
            ->whereIn('product_id', $productIds)
            ->whereNull('deleted_at')
            ->get(['product_id', 'unit', 'qty'])
            ->groupBy('product_id')
            ->map(fn ($items) => $items->pluck('qty', 'unit'));


        $result = collect();

        foreach ($pairs->unique(fn ($p) => $p['product_id'] . '_' . $p['unit_id']) as $pair) {
            $productId = $pair['product_id'];
            $unitId = $pair['unit_id'];
            $key = $productId . '_' . $unitId;
            $qtyMap = $unitQtyByProduct->get($productId) ?? collect();
            $baseUnitId = $baseUnitByProduct->get($productId);

            $prodMatch = $productionLatest->get($productId);

            if ($prodMatch && $prodMatch->quantity > 0) {
                $rawCost = $prodMatch->production_cost / $prodMatch->quantity;
                $unitCost = $this->convertUnitCost($rawCost, $prodMatch->unit, $unitId, $qtyMap);

                if ($unitCost !== null) {
                    $baseUnitCost = $baseUnitId !== null
                        ? $this->convertUnitCost($rawCost, $prodMatch->unit, (int) $baseUnitId, $qtyMap)
                        : null;

                    $result->put($key, [
                        'unit_cost' => $unitCost,
                        'cost_ref' => $prodMatch->invoice_no,
                        'base_unit_cost' => $baseUnitCost,
                    ]);
                    continue;
                }
            }

            $matMatch = $materialLatest->get($productId);

            if ($matMatch) {
                $rawCost = (float) $matMatch->current_wac;
                $unitCost = $this->convertUnitCost($rawCost, $matMatch->unit_id, $unitId, $qtyMap);

                if ($unitCost !== null) {
                    if ($matMatch->reference_type === 'purchase' && $matMatch->purchase_id) {
                        $ref = $matMatch->invoice_no ?: 'Purchase';
                    } elseif ($matMatch->reference_type === 'vas') {
                        $ref = $matMatch->invoice_no ?: 'VAS';
                    } elseif ($matMatch->reference_type === 'manual') {
                        $ref = 'Manual Entry';
                    } else {
                        $ref = 'MC#' . $matMatch->id;
                    }

                    $baseUnitCost = $baseUnitId !== null
                        ? $this->convertUnitCost($rawCost, $matMatch->unit_id, (int) $baseUnitId, $qtyMap)
                        : null;

                    $result->put($key, [
                        'unit_cost' => $unitCost,
                        'cost_ref' => $ref,
                        'base_unit_cost' => $baseUnitCost,
                    ]);
                    continue;
                }
            }

            // No cost resolvable in this unit -> leave unset, row gets dropped.
        }

        return $result;
    }

    /**
     * Convert a per-unit cost from its source unit into the target unit
     * using the product's unit->qty conversion map. Returns null (no
     * conversion possible) when the source and target units differ and
     * no conversion factor is on file — same as the original service's
     * behaviour, which then falls through to the next cost source.
     */
    protected function convertUnitCost(float $cost, ?int $fromUnit, int $toUnit, Collection $qtyMap): ?float
    {
        if (!$fromUnit || $fromUnit == $toUnit) {
            return $cost;
        }

        $fromQty = $qtyMap->get($fromUnit);
        $toQty = $qtyMap->get($toUnit);

        if ($fromQty && $toQty && $fromQty > 0) {
            return ($cost / $fromQty) * $toQty;
        }

        return null;
    }
}
