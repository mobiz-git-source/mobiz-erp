<?php

namespace App\Mobile\Services;

use Illuminate\Support\Facades\DB;

/**
 * (2026-11-18) GL accounts the same way the ERP finds them -- no more account_heads.sub_type
 * (that column is being removed from the ERP):
 *   - sales revenue  : each product's revenue_gl_id   (ERP sales_postSalesInvoiceAccounting)
 *   - sales return   : each product's return_gl_id    (ERP sales return posting)
 *   - PDC receivable : account_heads.is_pdc_receivable = 1
 *   - PDC payable    : account_heads.is_pdc_payable = 1
 */
class ApiProductGl
{
    /**
     * Split line amounts over the products' GL accounts.
     * $lines: rows with item_id and the amount column ($amountField, e.g. taxable).
     * Returns [gl_id => amount] (amounts rounded; lines at 0 are skipped).
     * Throws when a product with an amount has no GL: "Missing Revenue GL for product: X".
     */
    public static function legs($lines, string $glColumn, string $amountField, int $decimals, string $label): array
    {
        $ids = collect($lines)->pluck('item_id')->filter()->unique()->values()->all();
        $products = $ids ? DB::table('products')->whereIn('id', $ids)->get(['id', 'name', $glColumn])->keyBy('id') : collect();
        $legs = [];
        $missing = [];
        foreach ($lines as $l) {
            $amt = round((float) ($l->{$amountField} ?? 0), $decimals);
            if (abs($amt) < 0.5 / (10 ** $decimals)) continue;
            $p = $products[$l->item_id] ?? null;
            $gl = $p ? (int) ($p->{$glColumn} ?? 0) : 0;
            if (!$gl) {
                $missing[] = $p->name ?? ('product ' . $l->item_id);
                continue;
            }
            $legs[$gl] = round(($legs[$gl] ?? 0) + $amt, $decimals);
        }
        if ($missing) {
            throw new \Exception('Missing ' . $label . ' GL for product: ' . implode(', ', array_unique($missing)) . '. Set it in the product setup.');
        }
        return $legs;
    }

    /** Products in this request with an amount but no GL (for checks before anything is saved). */
    public static function missing(array $itemIds, array $amounts, string $glColumn): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $itemIds))));
        if (!$ids) return [];
        $products = DB::table('products')->whereIn('id', $ids)->get(['id', 'name', $glColumn])->keyBy('id');
        $out = [];
        foreach ($itemIds as $k => $id) {
            if ((float) ($amounts[$k] ?? 0) <= 0) continue;
            $p = $products[(int) $id] ?? null;
            if (!$p || !(int) ($p->{$glColumn} ?? 0)) $out[] = $p->name ?? ('product ' . $id);
        }
        return array_values(array_unique($out));
    }

    public static function pdcReceivable($storeId)
    {
        return DB::table('account_heads')->where('store_id', $storeId)->whereNull('deleted_at')->where('is_pdc_receivable', 1)->first();
    }

    public static function pdcPayable($storeId)
    {
        return DB::table('account_heads')->where('store_id', $storeId)->whereNull('deleted_at')->where('is_pdc_payable', 1)->first();
    }
}
